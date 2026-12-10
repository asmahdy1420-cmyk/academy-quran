<?php

namespace Modules\Communication\Http\V1\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Communication\Actions\MarkNotificationsRead;
use Modules\Communication\Models\Notification;
use Modules\SharedKernel\Time\LocalTimePresenter;

/** The signed-in person's inbox (mobile app and web). */
final class NotificationsController
{
    public function __construct(private readonly LocalTimePresenter $time) {}

    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->getAuthIdentifier();
        $page = Notification::query()->where('user_id', $userId)
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(50, max(1, (int) $request->query('per_page', 20))));

        return response()->json([
            'data' => collect($page->items())->map(fn (Notification $n) => [
                'id' => $n->id,
                'category' => $n->category,
                'template' => $n->template_key,
                'title' => $n->title,
                'body' => $n->body,
                'action' => (object) $n->action,
                'urgent' => $n->urgent,
                'read' => $n->read_at !== null,
                'created_at' => $this->time->present($n->created_at),
            ])->all(),
            'meta' => [
                'unread' => Notification::query()->where('user_id', $userId)->whereNull('read_at')->count(),
                'next_cursor' => $page->nextCursor()?->encode(),
            ],
        ]);
    }

    public function read(Request $request, MarkNotificationsRead $mark): JsonResponse
    {
        $request->validate(['ids' => ['sometimes', 'array', 'max:100'], 'ids.*' => ['string']]);
        $changed = $mark->handle($request->user()->getAuthIdentifier(), $request->has('ids') ? array_values($request->input('ids')) : null);

        return response()->json(['data' => ['marked' => $changed]]);
    }

    /** Notification choices (lite: the inbox only, so there is nothing to choose yet). */
    public function preferences(): JsonResponse
    {
        return response()->json(['data' => ['categories' => [], 'channels' => ['inbox'], 'quiet_hours' => null]]);
    }

    /** Push devices are not used by this product yet: accepted and forgotten, so the apps carry on. */
    public function registerDevice(): JsonResponse
    {
        return response()->json(['data' => ['registered' => false]], 202);
    }

    public function forgetDevice(): JsonResponse
    {
        return response()->json(null, 204);
    }
}
