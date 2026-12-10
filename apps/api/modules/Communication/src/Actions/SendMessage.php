<?php

namespace Modules\Communication\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Communication\Contracts\DTOs\Message;
use Modules\Communication\Contracts\NotificationLinks;
use Modules\Communication\Models\Notification;
use Modules\Communication\Queries\Recipients;
use Modules\Communication\Templates\Renderer;
use Modules\Communication\Templates\TemplateRegistry;
use Modules\SharedKernel\Time\TimeFormat;

/**
 * For each recipient: the message written in their language and time zone,
 * as an inbox entry (lite: the inbox only; the platform also delivers by
 * email, WhatsApp and push). A dedupe key sends at most once per person. A
 * template with :link gets each person's own link (NotificationLinks).
 */
final class SendMessage
{
    public function __construct(
        private readonly TemplateRegistry $templates,
        private readonly Renderer $renderer,
        private readonly Recipients $recipients,
        private readonly NotificationLinks $links,
    ) {}

    public function handle(Message $message): int
    {
        $template = $this->templates->get($message->template);
        $people = $this->recipients->find($message->recipients);
        if ($people === []) {
            return 0;
        }

        return DB::transaction(function () use ($message, $template, $people) {
            $sent = 0;
            foreach ($people as $person) {
                if ($message->dedupeKey !== null && Notification::query()->where('user_id', $person->id)->where('dedupe_key', $message->dedupeKey)->exists()) {
                    continue;
                }
                $data = $message->data;
                if (in_array('link', $template->placeholders(), true) && ! array_key_exists('link', $data)) {
                    $data['link'] = $this->links->personal($message->action, $person->id) ?? '';
                }
                $text = $this->renderer->render($template, $person->locale, $data, $person->timezone, TimeFormat::of($person->timeFormat));

                try {
                    DB::transaction(fn () => Notification::query()->create([
                        'user_id' => $person->id,
                        'template_key' => $template->key,
                        'category' => $template->category,
                        'title' => $text->title,
                        'body' => $text->body,
                        'action' => $message->action,
                        'dedupe_key' => $message->dedupeKey,
                        'urgent' => $message->urgent,
                    ]));
                } catch (UniqueConstraintViolationException) {
                    continue;   // sent by a run alongside this one
                }
                $sent++;
            }

            return $sent;
        });
    }
}
