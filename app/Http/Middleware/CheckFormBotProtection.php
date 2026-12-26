<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use RealRashid\SweetAlert\Facades\Alert;
use Symfony\Component\HttpFoundation\Response;

class CheckFormBotProtection
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.bot_protection.enabled', true)) {
            return $next($request);
        }

        // Honeypot check: hidden field must remain empty.
        if (filled($request->input('website_url'))) {
            Log::warning('Bot protection blocked request: honeypot field was filled.', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $this->reject($request, 'Permintaan tidak dapat diproses.');
        }

        // Minimum submit time check (when encrypted timestamp token is present).
        $rawTimestamp = $request->input('_form_ts');
        if (is_string($rawTimestamp) && $rawTimestamp !== '') {
            try {
                $renderedAt = (int) Crypt::decryptString($rawTimestamp);
                $minSeconds = (int) config('services.bot_protection.min_seconds', 2);

                if ($renderedAt <= 0 || (now()->timestamp - $renderedAt) < $minSeconds) {
                    Log::warning('Bot protection blocked request: form submitted too quickly.', [
                        'path' => $request->path(),
                        'ip' => $request->ip(),
                        'elapsed_seconds' => now()->timestamp - $renderedAt,
                    ]);

                    return $this->reject($request, 'Form dikirim terlalu cepat. Silakan coba lagi.');
                }
            } catch (\Throwable) {
                Log::warning('Bot protection blocked request: invalid form timestamp token.', [
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                ]);

                return $this->reject($request, 'Sesi formulir tidak valid. Silakan muat ulang halaman.');
            }
        }

        return $next($request);
    }

    private function reject(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        Alert::error('Error', $message);

        return redirect()->back()->withErrors(['bot_protection' => $message])->withInput();
    }
}
