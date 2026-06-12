<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        Setting::ensureDefaults();

        $settings = Setting::allKeyed();
        $activeTab = (string) ($request->query('tab', 'general'));
        $passwordErrors = $this->passwordErrorBag($request);

        if ($passwordErrors !== null && $passwordErrors->isNotEmpty()) {
            $activeTab = 'security';
        }

        return view('settings.index', [
            'settings' => $settings,
            'activeTab' => in_array($activeTab, ['general', 'appearance', 'security'], true) ? $activeTab : 'general',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Setting::ensureDefaults();
        $currentSettings = Setting::allKeyed();

        $validated = $request->validate([
            'business_tagline' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'date_format' => ['required', Rule::in(['M d, Y', 'd/m/Y', 'Y-m-d'])],
            'items_per_page' => ['required', 'integer', Rule::in([10, 15, 25, 50])],
            'accent_color' => ['required', Rule::in(['green', 'blue', 'indigo', 'purple', 'teal'])],
            'theme_mode' => ['required', Rule::in(['dark', 'light'])],
            'font_scale' => ['required', Rule::in(['compact', 'comfortable', 'large'])],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $logo = $request->file('logo');

        if ($logo instanceof UploadedFile) {
            if (! $logo->isValid()) {
                $message = $logo->getErrorMessage();

                if (in_array($logo->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    $message = 'The selected logo is too large. Please use an image smaller than 2 MB.';
                }

                throw ValidationException::withMessages([
                    'logo' => $message,
                ]);
            }

            $existingLogoPath = Setting::get('logo_path');

            if (filled($existingLogoPath) && Storage::disk('public')->exists((string) $existingLogoPath)) {
                Storage::disk('public')->delete((string) $existingLogoPath);
            }

            try {
                $logoPath = 'tenant-assets/logos/'.$logo->hashName();
                $stored = Storage::disk('public')->put($logoPath, $logo->get());

                if (! $stored) {
                    throw ValidationException::withMessages([
                        'logo' => 'The selected logo could not be saved. Please try again.',
                    ]);
                }
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'logo' => 'The selected logo could not be saved. Please try a smaller image or choose the file again.',
                ]);
            }

            Setting::set('logo_path', $logoPath);
        }

        foreach ([
            'business_tagline',
            'contact_number',
            'contact_email',
            'address',
            'currency_symbol',
            'date_format',
            'accent_color',
            'theme_mode',
            'font_scale',
        ] as $key) {
            Setting::set($key, (string) ($validated[$key] ?? ($currentSettings[$key] ?? '')));
        }

        Setting::set('items_per_page', (string) ($validated['items_per_page'] ?? ($currentSettings['items_per_page'] ?? '15')));

        $activeTab = (string) $request->input('active_tab', 'general');

        return redirect('/settings?tab='.urlencode($activeTab))->with('success', 'Settings updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()?->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect('/settings?tab=security')->with('success', 'Password updated successfully.');
    }

    private function passwordErrorBag(Request $request): ?MessageBag
    {
        $errors = $request->session()->get('errors');

        if (! $errors instanceof \Illuminate\Support\ViewErrorBag || ! $errors->hasBag('updatePassword')) {
            return null;
        }

        return $errors->getBag('updatePassword');
    }
}
