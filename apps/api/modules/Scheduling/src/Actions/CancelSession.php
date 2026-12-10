<?php

namespace Modules\Scheduling\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Scheduling\Domain\Enums\SessionStatus;
use Modules\Scheduling\Domain\Models\Session;

/** Cancels a lesson not yet held: its seats are freed (nobody is booked in it any more). */
final class CancelSession
{
    public function handle(Session|string $session, ?string $reason = null, ?string $actorId = null): Session
    {
        return DB::transaction(function () use ($session, $reason, $actorId) {
            $session = Session::query()->lockForUpdate()->findOrFail($session instanceof Session ? $session->id : $session);
            if (! in_array($session->status, [SessionStatus::Scheduled, SessionStatus::NeedsReview], true)) {
                throw ValidationException::withMessages(['session' => __('scheduling::lessons.errors.closed')]);
            }
            $session->forceFill(['status' => SessionStatus::Cancelled, 'cancel_reason' => $reason, 'decision' => ['by' => 'person', 'actor_id' => $actorId], 'version' => $session->version + 1])->save();
            DB::table('session_participants')->where('session_id', $session->id)->update(['is_active' => false, 'updated_at' => now()]);

            return $session;
        });
    }
}
