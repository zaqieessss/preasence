<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Holiday;
use App\Models\OfficeLocation;
use App\Models\WorkPolicy;
use App\Services\SeasonalThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->get('tab', 'policies');
        $policies = WorkPolicy::orderBy('id')->get();
        $locations = OfficeLocation::orderBy('id')->get();
        $holidays = Holiday::orderByDesc('date')->get();
        $seasonalEnabled = AppSetting::isSeasonalDecorationsEnabled();
        $seasonalOverride = AppSetting::getValue('seasonal_theme_override', 'auto');
        $currentSeasonalTheme = SeasonalThemeService::activeTheme(now('Asia/Jakarta'));
        $currentSeasonalMeta = SeasonalThemeService::meta($currentSeasonalTheme);

        return view('admin.settings.index', compact(
            'tab',
            'policies',
            'locations',
            'holidays',
            'seasonalEnabled',
            'seasonalOverride',
            'currentSeasonalTheme',
            'currentSeasonalMeta'
        ));
    }

    public function updatePolicy(Request $request, WorkPolicy $policy): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'work_mode' => ['required', 'in:wfo'],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/', 'after:start_time'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'weekly_grace_quota' => ['required', 'integer', 'min:0', 'max:7'],
            'require_gps_radius' => ['nullable', 'boolean'],
            'require_logbook' => ['nullable', 'boolean'],
        ]);

        $policy->update([
            'name' => $validated['name'],
            'work_mode' => $validated['work_mode'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
            'weekly_grace_quota' => $validated['weekly_grace_quota'],
            'require_gps_radius' => $request->boolean('require_gps_radius'),
            'require_logbook' => $request->boolean('require_logbook'),
        ]);

        return redirect()->route('admin.settings.index', ['tab' => 'policies'])
            ->with('success', 'Kebijakan kerja berhasil diperbarui.');
    }

    public function updateLocation(Request $request, OfficeLocation $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
        ]);

        $location->update($validated);

        return redirect()->route('admin.settings.index', ['tab' => 'locations'])
            ->with('success', 'Titik koordinat & radius kantor berhasil diperbarui.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Holiday::create(array_merge($validated, ['type' => 'holiday']));

        return redirect()->route('admin.settings.index', ['tab' => 'holidays'])
            ->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function updateSeasonalTheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seasonal_theme_override' => ['nullable', 'in:auto,imlek,valentine,eid_fitri,eid_adha,halloween,christmas'],
        ]);

        $enabled = $request->boolean('seasonal_decorations_enabled');
        AppSetting::setValue('seasonal_decorations_enabled', $enabled ? '1' : '0');
        AppSetting::setValue('seasonal_theme_override', $validated['seasonal_theme_override'] ?? 'auto');

        return redirect()->route('admin.settings.index', ['tab' => 'themes'])
            ->with('success', $enabled
                ? 'Pengaturan hiasan hari besar berhasil diperbarui.'
                : 'Hiasan hari besar otomatis berhasil dinonaktifkan.');
    }

    public function destroyHoliday(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return redirect()->route('admin.settings.index', ['tab' => 'holidays'])
            ->with('success', 'Hari libur berhasil dihapus.');
    }
}
