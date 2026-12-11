{{-- Works as a plain POST; landing.js sends it with fetch and shows the result in place (data-contact-form). --}}
@php
    $formErrors = $errors->getBag('contact');
    $sent = session('contact_sent');
    $fields = [
        'name' => ['type' => 'text', 'autocomplete' => 'name', 'required' => true, 'maxlength' => 100],
        'email' => ['type' => 'email', 'autocomplete' => 'email', 'required' => true, 'maxlength' => 255],
        'subject' => ['type' => 'text', 'autocomplete' => 'off', 'required' => false, 'maxlength' => 150],
    ];
@endphp
<form method="POST" action="{{ route('contact.send') }}" class="contact-form grid gap-5 sm:grid-cols-2" aria-label="{{ __('landing.contact.form.label') }}"
    data-contact-form data-sending="{{ __('landing.contact.form.sending') }}" data-failed="{{ __('landing.contact.form.failed') }}"
    data-throttled="{{ __('landing.contact.form.throttled') }}" data-invalid="{{ __('landing.contact.form.error') }}"
    @if ($recaptchaKey = \App\Support\Recaptcha::siteKey()) data-recaptcha="{{ $recaptchaKey }}" @endif>
    @csrf
    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">

    @foreach ($fields as $field => $attrs)
        <div class="{{ $field === 'subject' ? 'sm:col-span-2' : '' }}" data-field="{{ $field }}">
            <label for="contact-{{ $field }}" class="form-label">
                {{ __('landing.contact.form.'.$field) }}
                @unless ($attrs['required'])<span class="text-fg-3">({{ __('landing.contact.form.optional') }})</span>@endunless
            </label>
            <input id="contact-{{ $field }}" name="{{ $field }}" type="{{ $attrs['type'] }}" value="{{ old($field) }}" autocomplete="{{ $attrs['autocomplete'] }}"
                maxlength="{{ $attrs['maxlength'] }}" placeholder="{{ __('landing.contact.form.'.$field.'_placeholder') }}" class="form-input"
                @if ($attrs['required']) required @endif
                @if ($formErrors->has($field)) aria-invalid="true" @endif aria-describedby="contact-{{ $field }}-error">
            <p id="contact-{{ $field }}-error" class="form-error" data-error>{{ $formErrors->first($field) }}</p>
        </div>
    @endforeach

    <div class="sm:col-span-2" data-field="message">
        <label for="contact-message" class="form-label">{{ __('landing.contact.form.message') }}</label>
        <textarea id="contact-message" name="message" rows="5" minlength="10" maxlength="5000" required class="form-input resize-y"
            placeholder="{{ __('landing.contact.form.message_placeholder') }}"
            @if ($formErrors->has('message')) aria-invalid="true" @endif aria-describedby="contact-message-error">{{ old('message') }}</textarea>
        <p id="contact-message-error" class="form-error" data-error>{{ $formErrors->first('message') }}</p>
    </div>

    {{-- Honeypot: hidden from people and assistive tech, filled by bots. --}}
    <div class="absolute -left-[9999px] size-px overflow-hidden" aria-hidden="true">
        <label for="contact-website">{{ __('landing.contact.form.website') }}</label>
        <input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>

    <div class="flex flex-wrap items-center gap-4 sm:col-span-2">
        <button type="submit" class="btn btn-primary" data-submit>
            <x-icon name="arrow-up-right" :size="18" /><span data-submit-label>{{ __('landing.contact.form.submit') }}</span>
        </button>
        <p class="form-status text-sm" role="status" aria-live="polite" data-form-status @if ($sent) data-state="ok" @elseif ($formErrors->any()) data-state="error" @endif>
            @if ($sent){{ __('landing.contact.form.sent') }}@elseif ($formErrors->has('form')){{ $formErrors->first('form') }}@elseif ($formErrors->any()){{ __('landing.contact.form.error') }}@endif
        </p>
    </div>
    @if ($recaptchaKey)
        <p class="text-xs text-fg-3 sm:col-span-2">{!! __('landing.contact.form.recaptcha', [
            'privacy' => '<a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="underline hover:text-fg">'.e(__('landing.contact.form.recaptcha_privacy')).'</a>',
            'terms' => '<a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="underline hover:text-fg">'.e(__('landing.contact.form.recaptcha_terms')).'</a>',
        ]) !!}</p>
    @endif
</form>
