<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Services\DoctorStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    private const SECRET_FIELDS = [
        'chargily_public_key',
        'chargily_secret_key',
        'stripe_key',
        'stripe_secret',
        'stripe_webhook_secret',
        'paypal_client_id',
        'paypal_secret',
        'paypal_webhook_id',
    ];

    public function edit(): View
    {
        $doctor = currentDoctor();
        abort_if(! $doctor, 404);

        $configuredSecrets = [];
        foreach (self::SECRET_FIELDS as $field) {
            $configuredSecrets[$field] = filled($doctor->{$field});
        }

        return view('admin.settings.edit', [
            'doctor' => $doctor,
            'configuredSecrets' => $configuredSecrets,
            'hasSignature' => filled($doctor->signature_path)
                && DoctorStorage::isPathOwnedByDoctor((string) $doctor->signature_path, $doctor)
                && Storage::disk('local')->exists((string) $doctor->signature_path),
            'locale' => app()->getLocale(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $doctor = currentDoctor();
        abort_if(! $doctor, 404);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'full_name_ar' => ['nullable', 'string', 'max:255'],
            'clinic_name' => ['required', 'string', 'max:255'],
            'clinic_city' => ['required', 'string', 'max:255'],
            'clinic_country' => ['required', 'string', 'max:10'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'whatsapp_url' => ['nullable', 'url', 'max:255'],
            'brand_color' => ['nullable', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'],
            'locales_allowed' => ['required', 'array', 'min:1'],
            'locales_allowed.*' => ['string', Rule::in(['fr', 'en', 'ar'])],
            'default_sla_hours' => ['required', 'integer', 'min:12', 'max:720'],
            'purge_days' => ['required', 'integer', 'min:1', 'max:365'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'signature' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            // Direct payment gateway configuration (100% doctor revenue — zero commission)
            'chargily_mode' => ['nullable', 'string', Rule::in(['test', 'live'])],
            'chargily_base_url' => ['nullable', 'url', 'max:255'],
            'chargily_public_key' => ['nullable', 'string', 'max:1000'],
            'chargily_secret_key' => ['nullable', 'string', 'max:1000'],
            'stripe_key' => ['nullable', 'string', 'max:1000'],
            'stripe_secret' => ['nullable', 'string', 'max:1000'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:1000'],
            'paypal_mode' => ['nullable', 'string', Rule::in(['sandbox', 'live'])],
            'paypal_base_url' => ['nullable', 'url', 'max:255'],
            'paypal_client_id' => ['nullable', 'string', 'max:1000'],
            'paypal_secret' => ['nullable', 'string', 'max:1000'],
            'paypal_webhook_id' => ['nullable', 'string', 'max:1000'],
        ]);

        // Never accept slug, is_active, subscription_status, subscription_ends_at, onboarded_at, or is_platform_admin here.
        $localesAllowed = array_values(array_unique(array_intersect(
            ['fr', 'en', 'ar'],
            array_map('strval', $validated['locales_allowed'])
        )));

        $updates = [
            'full_name' => trim($validated['full_name']),
            'full_name_ar' => $this->nullableTrim($validated['full_name_ar'] ?? null),
            'clinic_name' => trim($validated['clinic_name']),
            'clinic_city' => trim($validated['clinic_city']),
            'clinic_country' => strtoupper(trim($validated['clinic_country'])),
            'email' => $this->nullableTrim($validated['email'] ?? null),
            'phone' => $this->nullableTrim($validated['phone'] ?? null),
            'whatsapp_url' => $this->nullableTrim($validated['whatsapp_url'] ?? null),
            'brand_color' => $this->nullableTrim($validated['brand_color'] ?? null) ?? ($doctor->brand_color ?: '#003366'),
            'locales_allowed' => ! empty($localesAllowed) ? $localesAllowed : ['fr'],
            'default_sla_hours' => (int) $validated['default_sla_hours'],
            'purge_days' => (int) $validated['purge_days'],
            'chargily_mode' => $this->nullableTrim($validated['chargily_mode'] ?? null) ?? $doctor->chargily_mode,
            'chargily_base_url' => $this->nullableTrim($validated['chargily_base_url'] ?? null) ?? $doctor->chargily_base_url,
            'paypal_mode' => $this->nullableTrim($validated['paypal_mode'] ?? null) ?? $doctor->paypal_mode,
            'paypal_base_url' => $this->nullableTrim($validated['paypal_base_url'] ?? null) ?? $doctor->paypal_base_url,
        ];

        // Only overwrite encrypted gateway credentials when a non-empty value is supplied.
        foreach (self::SECRET_FIELDS as $field) {
            $value = $this->nullableTrim($validated[$field] ?? null);
            if ($value !== null) {
                $updates[$field] = $value;
            }
        }

        DB::transaction(function () use ($request, $doctor, $updates): void {
            $doctor->update($updates);

            if ($request->hasFile('photo')) {
                $photo = $request->file('photo');
                $oldPhoto = $doctor->photo_path;
                $ext = strtolower($photo->extension() ?: 'jpg');
                $storedPhoto = DoctorStorage::putProfilePhoto($doctor, $photo, 'portrait_'.Str::random(10).'.'.$ext);
                $doctor->update(['photo_path' => 'storage/'.$storedPhoto]);

                if ($oldPhoto && str_starts_with($oldPhoto, 'storage/')) {
                    $oldRelative = substr($oldPhoto, 8);
                    if (DoctorStorage::isPathOwnedByDoctor($oldRelative, $doctor) && Storage::disk('public')->exists($oldRelative)) {
                        Storage::disk('public')->delete($oldRelative);
                    }
                }
            }

            if ($request->hasFile('signature')) {
                $storedSignature = DoctorStorage::putSignature($doctor, $request->file('signature'));
                $doctor->update(['signature_path' => $storedSignature]);
            }
        });

        SiteContent::clearAllCache($doctor->id);

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', __('admin_settings_saved_notice'));
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
