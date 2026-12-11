<?php

namespace App\Sandbox;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Once per email address, ever: the sandbox_email_claims table (platform-wide, never purged with a sandbox).
 *
 * An address is normalized (trimmed, lower case, "+tag" dropped; Gmail's dots dropped and googlemail.com read as
 * gmail.com) and kept only as an HMAC-SHA256 under the app key. A claim is inserted first, inside a transaction that
 * holds one advisory lock, together with the live-cap check: concurrent requests for one address cannot both win, and
 * a burst cannot overshoot sandbox.max_live (pending claims count as live). Refused for capacity, nothing is kept.
 */
final class EmailClaims
{
    public const PENDING = 'pending';

    public const SENT = 'sent';

    /** The advisory lock that serializes the cap check and the insert (any constant of this app's own). */
    private const LOCK = 7_402_118_311;

    public function __construct(private readonly Sandboxes $sandboxes) {}

    public static function normalize(string $email): string
    {
        $email = Str::lower(trim($email));
        $at = strrpos($email, '@');
        if ($at === false) {
            return $email;
        }
        $local = substr($email, 0, $at);
        $domain = substr($email, $at + 1);
        if (($plus = strpos($local, '+')) !== false) {
            $local = substr($local, 0, $plus);
        }
        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }
        if ($domain === 'gmail.com') {
            $local = str_replace('.', '', $local);
        }

        return $local.'@'.$domain;
    }

    public static function hash(string $email): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return hash_hmac('sha256', self::normalize($email), $key);
    }

    /** a***@gmail.com: enough for the visitor to recognize, nothing more. */
    public static function mask(string $email): string
    {
        $email = trim($email);
        $at = strrpos($email, '@');
        if ($at === false || $at === 0) {
            return '***';
        }

        return mb_substr($email, 0, 1).'***'.substr($email, $at);
    }

    /**
     * Claims $email: the new claim's id, or 'used' (claimed before, ever) or 'full' (no room: nothing kept).
     *
     * @return int|'used'|'full'
     */
    public function claim(string $email, string $lang): int|string
    {
        $db = self::db();

        try {
            return $db->transaction(function () use ($db, $email, $lang) {
                $db->select('select pg_advisory_xact_lock(?)', [self::LOCK]);
                $now = CarbonImmutable::now();
                $id = (int) $db->table('sandbox_email_claims')->insertGetId([
                    'email_hash' => self::hash($email), 'status' => self::PENDING, 'lang' => $lang,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                if ($this->sandboxes->live() + $this->pending($id) >= max(0, (int) config('sandbox.max_live', 50))) {
                    throw new SandboxesFull;
                }

                return $id;
            });
        } catch (UniqueConstraintViolationException) {
            return 'used';
        } catch (SandboxesFull) {
            return 'full';
        }
    }

    /**
     * Requests still being prepared (their sandbox not handed out yet), but $except.
     * A pending claim older than sandbox.pending_minutes is not counted: its job is long dead (sandbox:prune releases it).
     */
    public function pending(?int $except = null): int
    {
        return self::db()->table('sandbox_email_claims')->where('status', self::PENDING)->whereNull('sandbox_id')
            ->where('created_at', '>=', CarbonImmutable::now()->subMinutes(self::pendingMinutes()))
            ->when($except !== null, fn ($q) => $q->where('id', '!=', $except))->count();
    }

    /** @return object{id: int, status: string, lang: string, sandbox_id: ?string, attempts: int}|null */
    public function find(int $id): ?object
    {
        return self::db()->table('sandbox_email_claims')->where('id', $id)->first();
    }

    public function attach(int $id, string $academyId): void
    {
        self::db()->table('sandbox_email_claims')->where('id', $id)->update(['sandbox_id' => $academyId, 'updated_at' => CarbonImmutable::now()]);
    }

    public function attempted(int $id): void
    {
        self::db()->table('sandbox_email_claims')->where('id', $id)->increment('attempts', 1, ['updated_at' => CarbonImmutable::now()]);
    }

    public function sent(int $id): void
    {
        $now = CarbonImmutable::now();
        self::db()->table('sandbox_email_claims')->where('id', $id)->update(['status' => self::SENT, 'sent_at' => $now, 'updated_at' => $now]);
    }

    /** The email could not be delivered: the address may ask again. */
    public function release(int $id): void
    {
        self::db()->table('sandbox_email_claims')->where('id', $id)->where('status', self::PENDING)->delete();
    }

    /** Pending claims whose job never finished (a lost worker): released. */
    public function releaseStale(): int
    {
        return self::db()->table('sandbox_email_claims')->where('status', self::PENDING)
            ->where('created_at', '<', CarbonImmutable::now()->subMinutes(self::pendingMinutes()))->delete();
    }

    public static function pendingMinutes(): int
    {
        return max(5, (int) config('sandbox.pending_minutes', 30));
    }

    private static function db(): ConnectionInterface
    {
        return DB::connection('pgsql_platform');
    }
}
