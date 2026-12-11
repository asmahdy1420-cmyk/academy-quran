<?php

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use IntlDateFormatter;

/**
 * The one email of a self-serve sandbox (App\Sandbox\Jobs\SendSandboxAccess): the demo academy, a button that opens its
 * roles on the landing page (the access token only in the link's fragment, which never reaches a server), and each
 * role's account with its password and a one-click way in. Arabic (right to left) or English, HTML and plain text.
 *
 * Sent at platform level and marked as such (platformMark): RecipientGuard lets it through to the one visitor who asked,
 * while all other mail from a sandbox stays held back.
 */
final class SandboxAccessMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public const HEADER = 'X-Rattil-Platform-Mail';

    /** @param  array<string, mixed>  $sandbox  what ClaimSandbox::handOut answered */
    public function __construct(
        public readonly array $sandbox,
        public readonly ?string $visitorName,
        public readonly string $landingUrl,
        public readonly ?string $timezone = null,
    ) {
        $this->locale($this->lang());
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('sandbox.mail.subject', [], $this->lang()));
    }

    public function headers(): Headers
    {
        $to = $this->to[0]['address'] ?? '';

        return new Headers(text: [self::HEADER => self::platformMark((string) $to)]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.sandbox-access',
            text: 'mail.sandbox-access-text',
            with: $this->data(),
        );
    }

    /** What both views show. @return array<string, mixed> */
    public function data(): array
    {
        $lang = $this->lang();
        $landing = rtrim($this->landingUrl, '/');
        $token = (string) $this->sandbox['token'];

        return [
            'lang' => $lang,
            'dir' => $lang === 'ar' ? 'rtl' : 'ltr',
            'name' => filled($this->visitorName) ? trim((string) $this->visitorName) : null,
            'academy' => (string) $this->sandbox['academy']['name'],
            'openUrl' => $landing.'/#try&t='.$token,
            'roles' => array_map(fn (array $a) => $a + ['enter' => $landing.'/#try&t='.$token.'&role='.$a['role']], $this->sandbox['accounts']),
            'until' => self::formatTime(CarbonImmutable::parse($this->sandbox['expires_at']), $lang, $this->timezone),
            'hours' => (int) $this->sandbox['ttl_hours'],
            // Embedded in the message itself (cid:), so it shows without loading anything from the web.
            'logoPath' => resource_path('mail/rattil-icon-96.png'),
            'landing' => $landing,
            'demoUrl' => $landing.'/#demo',
            'contact' => (string) config('sandbox.contact_email', 'rattil@progma.tech'),
        ];
    }

    /** The HMAC that tells RecipientGuard this message is the platform's own, for this one recipient. */
    public static function platformMark(string $recipient): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return hash_hmac('sha256', 'sandbox-access|'.strtolower(trim($recipient)), $key);
    }

    /** "Saturday 12 December 2026, 10:30 AM (Europe/Istanbul)", in Arabic with Arabic-Indic digits. */
    public static function formatTime(CarbonImmutable $at, string $lang, ?string $timezone): string
    {
        $tz = $timezone !== null && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'UTC';
        $formatter = new IntlDateFormatter($lang === 'ar' ? 'ar' : 'en', IntlDateFormatter::FULL, IntlDateFormatter::SHORT, $tz);
        $label = $tz === 'UTC' ? ($lang === 'ar' ? 'بتوقيت غرينتش' : 'UTC') : self::zoneName($tz, $lang);

        return $formatter->format($at->getTimestamp()).' ('.$label.')';
    }

    /** "توقيت تركيا" / "Turkey Time" rather than "Europe/Istanbul"; the identifier if ICU has no name for it. */
    private static function zoneName(string $tz, string $lang): string
    {
        $name = \IntlTimeZone::createTimeZone($tz)->getDisplayName(false, \IntlTimeZone::DISPLAY_GENERIC_LOCATION, $lang === 'ar' ? 'ar' : 'en');

        return is_string($name) && $name !== '' && ! str_starts_with($name, 'GMT') ? $name : str_replace('_', ' ', $tz);
    }

    private function lang(): string
    {
        return ($this->sandbox['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
    }
}
