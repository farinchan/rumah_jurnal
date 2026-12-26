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
