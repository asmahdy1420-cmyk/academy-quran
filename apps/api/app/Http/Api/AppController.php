<?php

namespace App\Http\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Modules\Identity\Contracts\PersonalChannel;
use Modules\People\Contracts\FamilyView;
use Modules\People\Contracts\DTOs\Learner;
use Modules\People\Contracts\PeopleApi;
use Modules\Platform\Contracts\BrandingApi;
use Modules\SharedKernel\Plans\AcademyPlan;
use Modules\SharedKernel\Realtime\BrowserEcho;
use Modules\SharedKernel\Time\ViewerClock;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** What the web portal and the mobile app ask before and around everything else: the look, my learners, live updates. */
final class AppController
{
    /**
     * The academy's look (public: needed before sign-in).
     *
     * time_format is h12 or h24; modules are the optional modules that are on; app is the oldest app version served.
     */
    public function branding(BrandingApi $branding, ViewerClock $clock, AcademyPlan $plan): JsonResponse
    {
        return response()->json([
            'data' => $branding->current()->toArray(),
            'time_format' => $clock->academy()->value,
            'modules' => array_map(fn ($feature) => $feature->value, $plan->modules()),
            'app' => [
                'min_version' => (string) config('platform.app.min_version'),
                'android_url' => config('platform.app.android_url'),
                'ios_url' => config('platform.app.ios_url'),
            ],
        ])->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * My learners.
     *
     * The student themselves first, then their children; pass one's id as learner_id to the family endpoints.
     */
    public function learners(Request $request, FamilyView $family, PeopleApi $people): JsonResponse
    {
        $viewer = (string) $request->user()?->getAuthIdentifier();

        return response()->json([
            'data' => array_map(fn (Learner $l) => [
                'id' => $l->id,
                'name' => $l->name,
                'is_self' => $l->isSelf,
                'stage' => $people->studentProfile($l->id)->stage->value,
            ], $family->learners($viewer)),
            'viewer_stage' => $family->stage($viewer)->value,
        ]);
    }

    /** Where to listen for live updates (Reverb); enabled is false when the server does not broadcast. */
    public function realtime(Request $request): JsonResponse
    {
        $echo = BrowserEcho::config($request);

        return response()->json(['data' => [
            'enabled' => $echo !== null,
            'key' => $echo['key'] ?? null,
            'host' => $echo === null ? null : config('broadcasting.connections.reverb.client.host'),
            'port' => $echo['wsPort'] ?? null,
            'tls' => (bool) ($echo['forceTLS'] ?? true),
            'channel' => PersonalChannel::name((string) $request->user()?->getAuthIdentifier()),
        ]]);
    }

    /** Signs a socket's subscription to my own private channel. */
    public function realtimeAuth(Request $request): JsonResponse
    {
        $request->validate([
            'socket_id' => ['required', 'string', 'max:64', 'regex:/^\d+\.\d+$/'],
            'channel_name' => ['required', 'string', 'max:200', 'starts_with:private-'],
        ]);
        if (BrowserEcho::config($request) === null) {
            throw new NotFoundHttpException;
        }
        $signed = Broadcast::auth($request);

        return response()->json(['auth' => is_array($signed) ? (string) ($signed['auth'] ?? '') : '']);
    }
}
