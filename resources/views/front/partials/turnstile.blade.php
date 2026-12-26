@if (config('services.bot_protection.enabled', true))
    <div style="position:absolute; left:-9999px; top:-9999px; width:1px; height:1px; overflow:hidden;" aria-hidden="true">
        <label for="website_url_{{ $action ?? 'form' }}">Website</label>
        <input type="text" id="website_url_{{ $action ?? 'form' }}" name="website_url" value="" tabindex="-1" autocomplete="off">
    </div>
    <input type="hidden" name="_form_ts" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) now()->timestamp) }}">
@endif

@if (config('services.turnstile.enabled', true) && filled(config('services.turnstile.site_key')))
    <div class="my-3">
        <div class="cf-turnstile"
            data-sitekey="{{ config('services.turnstile.site_key') }}"
            @if (! empty($action)) data-action="{{ $action }}" @endif
            data-theme="{{ $theme ?? 'auto' }}"></div>
        @error('cf-turnstile-response')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
