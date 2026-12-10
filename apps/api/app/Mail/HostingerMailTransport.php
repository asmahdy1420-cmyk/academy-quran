<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends through the Hostinger Mail API (POST /api/v1/mailboxes/{mailbox}/send) with a mailbox-scoped token,
 * so the server never holds the mailbox password. The message leaves from the mailbox's own address; the
 * From name is kept as the display name.
 */
final class HostingerMailTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $token,
        private readonly string $mailbox,
        private readonly string $endpoint = 'https://api.mail.hostinger.com',
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $list = fn (array $addresses) => array_map(fn (Address $a) => $a->getAddress(), $addresses);

        $body = array_filter([
            'to' => $list($email->getTo()),
            'cc' => $list($email->getCc()),
            'bcc' => $list($email->getBcc()),
            'subject' => $email->getSubject(),
            'text' => $email->getTextBody(),
            'html' => $email->getHtmlBody(),
            'displayName' => ($email->getFrom()[0] ?? null)?->getName() ?: null,
            'attachments' => $this->attachments($email),
        ], fn ($value) => $value !== null && $value !== []);

        $response = Http::withToken($this->token)->acceptJson()->asJson()->timeout(20)
            ->post(rtrim($this->endpoint, '/').'/api/v1/mailboxes/'.rawurlencode($this->mailbox).'/send', $body);

        if (! $response->successful()) {
            throw new RuntimeException('Hostinger Mail API refused the message: HTTP '.$response->status());
        }
    }

    /** @return list<array<string, string>> */
    private function attachments(Email $email): array
    {
        $files = [];
        foreach ($email->getAttachments() as $part) {
            $file = [
                'filename' => $part->getFilename() ?? 'attachment',
                'content' => base64_encode($part->getBody()),
                'contentType' => $part->getMediaType().'/'.$part->getMediaSubtype(),
            ];
            if ($part->getDisposition() === 'inline' && $part->hasContentId()) {
                $file['cid'] = $part->getContentId();
            }
            $files[] = $file;
        }

        return $files;
    }

    public function __toString(): string
    {
        return 'hostinger';
    }
}
