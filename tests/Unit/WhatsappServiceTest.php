<?php

use App\Services\WhatsappService;
use Illuminate\Support\Facades\Http;

uses(Tests\TestCase::class);

beforeEach(function () {
    config([
        'services.whatsapp.chatery_url' => 'https://api.chatery.test',
        'services.whatsapp.chatery_session' => 'test-session',
    ]);
});

it('keeps an explicitly supplied international WhatsApp country code', function () {
    Http::fake([
        '*' => Http::response([], 200),
    ]);

    (new WhatsappService)->sendMessage('+1 415 555 0123', 'Test message');

    Http::assertSent(fn ($request) => $request['chatId'] === '14155550123');
});

it('converts a local Indonesian WhatsApp number to country code 62', function () {
    Http::fake([
        '*' => Http::response([], 200),
    ]);

    (new WhatsappService)->sendMessage('0812-3456-7890', 'Test message');

    Http::assertSent(fn ($request) => $request['chatId'] === '6281234567890');
});

it('skips sending safely when whatsapp credentials are not configured', function () {
    Http::fake();

    config([
        'services.whatsapp.chatery_url' => null,
        'services.whatsapp.chatery_session' => null,
    ]);

    $result = (new WhatsappService)->sendMessage('0812-3456-7890', 'Test message');

    expect($result['success'])->toBeFalse();
    Http::assertNothingSent();
});
