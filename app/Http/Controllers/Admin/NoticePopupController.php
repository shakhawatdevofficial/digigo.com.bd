<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateNoticePopupRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NoticePopupController extends Controller
{
    /**
     * Display the notice popup settings page.
     */
    public function edit(): View
    {
        return view('admin.appearance.popup', [
            'settings' => Setting::allCached(),
        ]);
    }

    /**
     * Update the notice popup.
     */
    public function update(UpdateNoticePopupRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isChanged = false;

        foreach (['popup_type', 'popup_title', 'popup_content', 'popup_link'] as $field) {
            $value = (string) ($validated[$field] ?? '');
            $isChanged = $isChanged || $value !== (string) Setting::get($field, '');
            Setting::set($field, $value, 'popup', 'text');
        }

        if ($request->hasFile('popup_image')) {
            $currentImage = Setting::get('popup_image');
            Setting::set('popup_image', $request->file('popup_image')->store('settings/popup', 'public'), 'popup', 'image');

            if ($currentImage && Storage::disk('public')->exists($currentImage)) {
                Storage::disk('public')->delete($currentImage);
            }
            $isChanged = true;
        }

        // Visitors remember the version they have seen, so a new one makes the changed notice appear again
        if ($isChanged) {
            Setting::set('popup_version', Str::lower(Str::random(10)), 'popup', 'text');
        }

        Setting::set('popup_frequency', $validated['popup_frequency'], 'popup', 'text');
        Setting::set('popup_enabled', $request->boolean('popup_enabled') ? '1' : '0', 'popup', 'boolean');

        return redirect()->route('admin.appearance.popup')
            ->with('success', 'Notice popup has been updated.');
    }
}
