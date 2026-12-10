<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'mail.default' => 'hostinger',
        'mail.mailers.hostinger.token' => 'test-token',
        'mail.mailers.hostinger.mailbox' => 'AC123',
        'mail.from' => ['address' => 'rattil@progma.tech', 'name' => 'Rattil'],
    ]);
});

it('sends through the Hostinger Mail API with the mailbox token', function () {
    Http::fake(['api.mail.hostinger.com/*' => Http::response(null, 204)]);

    Mail::raw('Salam', fn ($m) => $m->to('someone@example.com')->subject('Hello'));

    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.mail.hostinger.com/api/v1/mailboxes/AC123/send'
        && $r->hasHeader('Authorization', 'Bearer test-token')
        && $r['to'] === ['someone@example.com']
        && $r['subject'] === 'Hello'
        && $r['text'] === 'Salam'
        && $r['displayName'] === 'Rattil');
});

it('fails loudly when the API refuses the message', function () {
    Http::fake(['api.mail.hostinger.com/*' => Http::response(['message' => 'no'], 403)]);

    Mail::raw('Salam', fn ($m) => $m->to('someone@example.com')->subject('Hello'));
})->throws(RuntimeException::class);

it('holds back mail to domains outside MAIL_ALLOWED_DOMAINS', function () {
    config(['mail.allowed_domains' => 'progma.tech']);
    Http::fake(['api.mail.hostinger.com/*' => Http::response(null, 204)]);

    Mail::raw('x', fn ($m) => $m->to('stranger@example.com')->subject('Spam?'));
    Http::assertNothingSent();

    Mail::raw('x', fn ($m) => $m->to('team@progma.tech')->subject('Ok'));
    Http::assertSentCount(1);
});
