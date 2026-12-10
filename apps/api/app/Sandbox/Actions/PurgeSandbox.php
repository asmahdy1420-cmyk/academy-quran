<?php

namespace App\Sandbox\Actions;

use App\Sandbox\Sandboxes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Modules\Platform\Models\Academy;
use RuntimeException;

/**
 * Deletes a sandbox for good: every row of the academy in every tenant table, the academy, and its files.
 *
 * As lms_owner (who owns the tables) with the academy set as the tenant, so row-level security lets it see the rows;
 * the tables' foreign keys restrict deletes, so the tables are emptied children first (a table that still has a
 * child is tried again after the others). The audit log is append-only (a trigger): that trigger is off only
 * inside this one transaction. Only ever a sandbox, or the fixed demo when it is rebuilt (demo(), from
 * DemoCatchUpSeeder): real academies are refused.
 */
final class PurgeSandbox
{
    public function __construct(private readonly Sandboxes $sandboxes) {}

    public function handle(Academy $academy): void
    {
        if (! $academy->is_sandbox) {
            throw new LogicException("Academy {$academy->slug} is not a sandbox.");
        }
        $this->purge($academy);
    }

    /** The fixed demo ("demo"), before it is made again with the demo of this version. */
    public function demo(Academy $academy): void
    {
        if ($academy->slug !== 'demo' || $academy->is_sandbox) {
            throw new LogicException("Academy {$academy->slug} is not the fixed demo.");
        }
        $this->purge($academy);
    }

    private function purge(Academy $academy): void
    {
        $id = (string) $academy->id;
        $db = DB::connection('pgsql_owner');

        $tables = $db->table('information_schema.columns')->where('table_schema', 'public')->where('column_name', 'academy_id')
            ->whereIn('table_name', fn ($q) => $q->from('information_schema.tables')->select('table_name')->where('table_schema', 'public')->where('table_type', 'BASE TABLE'))
            ->orderBy('table_name')->pluck('table_name')->all();

        $db->transaction(function () use ($db, $id, $tables) {
            $db->select("select set_config('app.tenant_id', ?, true)", [$id]);
            $db->statement('alter table audit_logs disable trigger audit_logs_append_only');

            $pending = $tables;
            for ($pass = 0; $pending !== [] && $pass <= count($tables); $pass++) {
                foreach ($pending as $i => $table) {
                    $db->statement('savepoint sandbox_purge');
                    try {
                        $db->delete('delete from "'.$table.'" where academy_id = ?', [$id]);
                        $db->statement('release savepoint sandbox_purge');
                        unset($pending[$i]);
                    } catch (QueryException $e) {
                        if ($e->getCode() !== '23503') {
                            throw $e;
                        }
                        // Still referenced by a table not emptied yet: next pass.
                        $db->statement('rollback to savepoint sandbox_purge');
                    }
                }
            }
            if ($pending !== []) {
                throw new RuntimeException('Could not empty: '.implode(', ', $pending));
            }

            $db->statement('alter table audit_logs enable trigger audit_logs_append_only');
            $db->delete('delete from academies where id = ? and (is_sandbox or slug = ?)', [$id, 'demo']);
        });

        foreach (['local', 'public'] as $disk) {
            Storage::disk($disk)->deleteDirectory('academies/'.$id);
        }
        $this->sandboxes->forget($id);
    }
}
