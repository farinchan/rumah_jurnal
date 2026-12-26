<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Turnstile implements ValidationRule
{
    public function __construct(
        private readonly ?string $expectedAction = null,
    ) {}

    public static function rule(?string $expectedAction = null): array
    {
        if (! config('services.turnstile.enabled', true)) {
            return ['nullable'];
        }

        return ['required', 'string', new self($expectedAction)];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! config('services.turnstile.enabled', true)) {
            return;
        }

        $secretKey = config('services.turnstile.secret_key');

        if (! is_string($secretKey) || trim($secretKey) === '') {
            Log::warning('Cloudflare Turnstile verification skipped or failed: TURNSTILE_SECRET_KEY is not configured.');
            $fail('Verifikasi keamanan sedang tidak tersedia. Silakan coba lagi nanti.');

            return;
        }

        if (! is_string($value) || trim($value) === '') {
            $fail('Verifikasi keamanan wajib diselesaikan.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.turnstile.timeout', 10))
                ->post((string) config('services.turnstile.verify_url'), [
                    'secret' => $secretKey,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if (! $response->successful() || $response->json('success') !== true) {
                Log::info('Cloudflare Turnstile verification rejected.', [
                    'status' => $response->status(),
                    'error_codes' => $response->json('error-codes'),
                    'ip' => request()->ip(),
                ]);

                $fail('Verifikasi keamanan gagal. Silakan coba lagi.');

                return;
            }

            $returnedAction = $response->json('action');
            if ($this->expectedAction !== null && is_string($returnedAction) && $returnedAction !== '' && $returnedAction !== $this->expectedAction) {
                Log::warning('Cloudflare Turnstile action mismatch.', [
                    'expected' => $this->expectedAction,
                    'actual' => $returnedAction,
                    'ip' => request()->ip(),
                ]);

                $fail('Verifikasi keamanan tidak sesuai untuk formulir ini.');

                return;
            }

            if (config('services.turnstile.verify_hostname', true)) {
                $returnedHost = $response->json('hostname');
                $allowedHosts = array_filter([
                    request()->getHost(),
                    parse_url((string) config('app.url'), PHP_URL_HOST),
                ]);

                if (is_string($returnedHost) && $returnedHost !== '' && ! in_array($returnedHost, $allowedHosts, true)) {
                    Log::warning('Cloudflare Turnstile hostname mismatch.', [
                        'allowed' => $allowedHosts,
                        'actual' => $returnedHost,
                        'ip' => request()->ip(),
                    ]);

                    $fail('Verifikasi keamanan tidak valid untuk domain ini.');
                }
            }
        } catch (\Throwable $exception) {
            Log::error('Cloudflare Turnstile verification request failed.', [
                'exception' => $exception->getMessage(),
                'ip' => request()->ip(),
            ]);

            $fail('Gagal memverifikasi keamanan. Silakan coba lagi.');
        }
    }
}
