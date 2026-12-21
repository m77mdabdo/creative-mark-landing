<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Each ID must match the platform's own format, so nothing but an ID can ever reach the page's scripts. */
class PixelSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-leads') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/', '', $v)) : $v;
        $data = array_map($clean, $this->only(['meta', 'snap', 'tiktok', 'google_ads', 'google_ads_label', 'ga4', 'gsc']));

        // Google shows the conversion as "AW-123456789/AbC-D_efG": split it if pasted whole.
        if (! empty($data['google_ads']) && str_contains($data['google_ads'], '/')) {
            [$id, $label] = explode('/', $data['google_ads'], 2);
            $data['google_ads'] = $id;
            $data['google_ads_label'] = $data['google_ads_label'] ?: $label;
        }
        if (! empty($data['google_ads']) && preg_match('/^\d{9,11}$/', $data['google_ads'])) {
            $data['google_ads'] = 'AW-'.$data['google_ads'];
        }
        if (! empty($data['tiktok'])) {
            $data['tiktok'] = strtoupper($data['tiktok']);
        }
        if (! empty($data['ga4'])) {
            $data['ga4'] = strtoupper($data['ga4']);
        }
        // Search Console gives the whole tag: keep only what is inside content="…"
        if (! empty($data['gsc']) && preg_match('/content=["\']([^"\']+)["\']/', $data['gsc'], $m)) {
            $data['gsc'] = $m[1];
        }
        if (! empty($data['snap'])) {
            $data['snap'] = strtolower($data['snap']);
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'meta' => ['nullable', 'regex:/^\d{15,16}$/'],
            'snap' => ['nullable', 'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/'],
            'tiktok' => ['nullable', 'regex:/^[A-Z0-9]{20}$/'],
            'google_ads' => ['nullable', 'regex:/^AW-\d{9,11}$/'],
            'google_ads_label' => ['nullable', 'required_with:google_ads', 'regex:/^[A-Za-z0-9_-]{6,40}$/'],
            'ga4' => ['nullable', 'regex:/^G-[A-Z0-9]{6,14}$/'],
            'gsc' => ['nullable', 'regex:/^[A-Za-z0-9_-]{20,80}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'meta.regex' => 'Meta Pixel ID لازم يكون أرقام بس (15 أو 16 رقم).',
            'snap.regex' => 'Snap Pixel ID شكله كده: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
            'tiktok.regex' => 'TikTok Pixel ID لازم يكون 20 حرف/رقم إنجليزي.',
            'google_ads.regex' => 'Google Ads ID شكله كده: AW-123456789',
            'google_ads_label.required_with' => 'لازم Conversion label مع Google Ads ID عشان الحجز يتحسب.',
            'google_ads_label.regex' => 'Conversion label حروف وأرقام إنجليزي (6–40).',
            'ga4.regex' => 'GA4 Measurement ID شكله كده: G-XXXXXXXXXX',
            'gsc.regex' => 'كود Search Console هو اللي جوه content="…" في الـ meta tag (حروف وأرقام).',
        ];
    }
}
