<?php

namespace App\Mail;

use App\Sandbox\Sandboxes;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

/**
 * On a public demo anyone can sign in and invite people: mail.allowed_domains (MAIL_ALLOWED_DOMAINS) keeps such
 * a server from mailing strangers. A message with any recipient outside those domains is not sent. Empty: no limit.
 * Nothing at all is sent for a self-serve sandbox (App\Sandbox): its addresses are made up, and its visitors are strangers.
 *
 * The one exception is the platform's own email that hands a visitor their sandbox (SandboxAccessMail): it carries an
 * HMAC (under the app key) of its single recipient, so it reaches the address that asked for it and nothing else can
 * pass as it. The mark is taken off before the message leaves.
 */
final class RecipientGuard
{
    public function __construct(private readonly Sandboxes $sandboxes) {}

    public function handle(MessageSending $event): ?bool
    {
        if ($this->isPlatformMail($event)) {
            return null;
        }

        if ($this->sandboxes->current()) {
            Log::info('Mail held back: sent from a sandbox academy.');

            return false;
        }

        $allowed = array_filter(array_map(
            fn (string $d) => strtolower(trim($d)),
            explode(',', (string) config('mail.allowed_domains', '')),
        ));
        if ($allowed === []) {
            return null;
        }

        $message = $event->message;
        $recipients = array_merge($message->getTo(), $message->getCc(), $message->getBcc());
        foreach ($recipients as $address) {
            /** @var Address $address */
            $domain = strtolower(substr(strrchr($address->getAddress(), '@') ?: '', 1));
            if (! in_array($domain, $allowed, true)) {
                Log::info('Mail held back: a recipient is outside MAIL_ALLOWED_DOMAINS.', ['domain' => $domain]);

                return false;
            }
        }

        return null;
    }

    /** SandboxAccessMail to exactly the one address its mark was made for (the mark is removed either way). */
    private function isPlatformMail(MessageSending $event): bool
    {
        $headers = $event->message->getHeaders();
        if (! $headers->has(SandboxAccessMail::HEADER)) {
            return false;
        }
        $mark = (string) $headers->get(SandboxAccessMail::HEADER)?->getBodyAsString();
        $headers->remove(SandboxAccessMail::HEADER);

        $message = $event->message;
        $to = $message->getTo();
        if (count($to) !== 1 || $message->getCc() !== [] || $message->getBcc() !== []) {
            return false;
        }

        return hash_equals(SandboxAccessMail::platformMark($to[0]->getAddress()), $mark);
    }
}
