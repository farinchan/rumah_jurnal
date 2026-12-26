<?php

use App\Models\SettingWebsite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    SettingWebsite::create([
        'name' => 'Rumah Jurnal Test',
    ]);

    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ]);
});

it('renders turnstile widget and script on frontend auth and contact forms when enabled', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('cf-turnstile', false)
        ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
        ->assertSee('data-action="login"', false);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-action="register"', false);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('data-action="forgot_password"', false);

    $this->get(route('contact.index'))
        ->assertOk()
        ->assertSee('data-action="contact"', false);
});

it('hides turnstile widget when disabled', function () {
    config(['services.turnstile.enabled' => false]);

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('cf-turnstile', false)
        ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
});

it('rejects contact submission when turnstile token is missing', function () {
    $this->post(route('contact.send'), [
        'name' => 'Tester',
        'email' => 'tester@example.com',
        'phone' => '081234567890',
        'subject' => 'Halo',
        'message' => 'Pesan uji coba.',
    ])->assertSessionHasErrors('cf-turnstile-response');

    $this->assertDatabaseCount('messages', 0);
});

it('rejects contact submission when cloudflare turnstile verification fails', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ], 200),
    ]);

    $this->post(route('contact.send'), [
        'name' => 'Tester',
        'email' => 'tester@example.com',
        'phone' => '081234567890',
        'subject' => 'Halo',
        'message' => 'Pesan uji coba.',
        'cf-turnstile-response' => 'invalid-token',
    ])->assertSessionHasErrors('cf-turnstile-response');

    $this->assertDatabaseCount('messages', 0);
});

it('accepts contact submission when cloudflare turnstile verification succeeds', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
        ], 200),
    ]);

    $this->post(route('contact.send'), [
        'name' => 'Tester',
        'email' => 'tester@example.com',
        'phone' => '081234567890',
        'subject' => 'Halo',
        'message' => 'Pesan uji coba.',
        'cf-turnstile-response' => 'valid-token',
    ])->assertSessionHasNoErrors();

    Http::assertSent(function ($request) {
        return $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === '1x0000000000000000000000000000000AA'
            && $request['response'] === 'valid-token';
    });

    $this->assertDatabaseCount('messages', 1);
});

it('fails closed when turnstile is enabled but secret key is missing', function () {
    config(['services.turnstile.secret_key' => null]);

    Http::fake();

    $this->post(route('contact.send'), [
        'name' => 'Tester',
        'email' => 'tester@example.com',
        'phone' => '081234567890',
        'subject' => 'Halo',
        'message' => 'Pesan uji coba.',
        'cf-turnstile-response' => 'some-token',
    ])->assertSessionHasErrors('cf-turnstile-response');

    Http::assertNothingSent();
    $this->assertDatabaseCount('messages', 0);
});
