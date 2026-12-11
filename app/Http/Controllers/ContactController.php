<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Support\Locales;
use App\Support\Recaptcha;
use App\Support\SiteMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class ContactController extends Controller
{
    private const FIELDS = ['name', 'email', 'subject', 'message'];

    public function __invoke(Request $request): JsonResponse|RedirectResponse
    {
        $locale = $request->input('locale');
        app()->setLocale(Locales::isSupported($locale) ? $locale : Locales::default());
        // Bots fill every field; people never see this one. Pretend it worked.
        if (filled($request->input('website'))) {
            return $this->respond($request, true);
        }

        $validator = Validator::make($request->only(self::FIELDS), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        if ($validator->fails()) {
            $errors = collect($validator->errors()->keys())
                ->mapWithKeys(fn ($field) => [$field => __("landing.contact.form.invalid.{$field}")])->all();

            return $this->respond($request, false, $errors, 422);
        }
        $data = $validator->validated();

        if (! Recaptcha::passes($request->input('recaptcha_token'), 'contact', $request->ip())) {
            return $this->respond($request, false, ['form' => __('landing.contact.form.captcha')], 403);
        }

        if (! SiteMailer::configured()) {
            Log::warning('Contact form message dropped: SMTP is not configured in Settings → Email.');

            return $this->respond($request, false, ['form' => __('landing.contact.form.failed')], 503);
        }

        $name = $this->line($data['name']);
        try {
            // Shown as "Visitor Name" in the inbox; Reply-To is the visitor's email (see ContactMessage).
            SiteMailer::send(new ContactMessage(
                senderName: $name,
                senderEmail: $data['email'],
                topic: $this->line($data['subject'] ?? ''),
                body: trim($data['message']),
                siteName: (string) Setting::get('site_name'),
            ), $name);
        } catch (Throwable $e) {
            report($e);

            return $this->respond($request, false, ['form' => __('landing.contact.form.failed')], 503);
        }

        return $this->respond($request, true);
    }

    /** One line of header-safe text: no control characters or line breaks. */
    private function line(string $value): string
    {
        return trim(preg_replace('/[\p{Cc}\p{Zl}\p{Zp}]+/u', ' ', $value));
    }

    /** @param array<string, string> $errors */
    private function respond(Request $request, bool $sent, array $errors = [], int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json($sent ? ['message' => __('landing.contact.form.sent')] : ['errors' => $errors], $status);
        }

        // The form lives on the home page; never redirect to the Referer.
        $back = redirect()->to(Locales::url(app()->getLocale()).'#contact');

        return $sent
            ? $back->with('contact_sent', true)
            : $back->withErrors($errors, 'contact')->withInput($request->only(self::FIELDS));
    }
}
