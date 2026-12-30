<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $bankInfo = Setting::bankInfo();

        $settings = [
            Setting::KEY_BRAND_NAME => Setting::brandName(),
            Setting::KEY_BRAND_TAGLINE => Setting::brandTagline(),
            Setting::KEY_STUDIO_ADDRESS => Setting::studioAddress(),
            Setting::KEY_WHATSAPP_NUMBER => Setting::whatsappNumber(),
            Setting::KEY_ARRIVAL_POLICY => Setting::arrivalPolicy(),
            Setting::KEY_BANK_NAME => $bankInfo['bank_name'],
            Setting::KEY_BANK_ACCOUNT_NAME => $bankInfo['bank_account_name'],
            Setting::KEY_BANK_ACCOUNT_NUMBER => $bankInfo['bank_account_number'],
        ];

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        Setting::setMany($request->validated());

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan brand dan studio berhasil disimpan.');
    }
}
