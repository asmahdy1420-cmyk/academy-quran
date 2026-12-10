<?php

namespace App\Mail;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

/**
 * On a public demo anyone can sign in and invite people: mail.allowed_domains (MAIL_ALLOWED_DOMAINS) keeps such
 * a server from mailing strangers. A message with any recipient outside those domains is not sent. Empty: no limit.
 */
final class RecipientGuard
{
    public function handle(MessageSending $event): ?bool
    {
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
}
