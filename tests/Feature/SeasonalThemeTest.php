<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SeasonalThemeService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeasonalThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_seasonal_theme_service_detects_all_major_events(): void
    {
        $this->assertSame('valentine', SeasonalThemeService::detectEventForDate(Carbon::parse('2026-02-14')));
        $this->assertSame('eid_fitri', SeasonalThemeService::detectEventForDate(Carbon::parse('2026-03-20')));
        $this->assertSame('eid_adha', SeasonalThemeService::detectEventForDate(Carbon::parse('2026-05-27')));
        $this->assertSame('halloween', SeasonalThemeService::detectEventForDate(Carbon::parse('2026-10-31')));
        $this->assertSame('christmas', SeasonalThemeService::detectEventForDate(Carbon::parse('2026-12-17')));

        $this->assertSame('eid_fitri', SeasonalThemeService::detectEventForDate(Carbon::parse('2027-03-10')));
        $this->assertSame('eid_adha', SeasonalThemeService::detectEventForDate(Carbon::parse('2027-05-16')));

        $this->assertNull(SeasonalThemeService::detectEventForDate(Carbon::parse('2026-02-20')));
        $this->assertNull(SeasonalThemeService::detectEventForDate(Carbon::parse('2026-07-10')));
    }

    public function test_admin_can_toggle_seasonal_decorations_off_and_on(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->travelTo(Carbon::parse('2026-12-17 09:00:00', 'Asia/Jakarta'));

        // Enabled by default
        $this->assertSame('christmas', SeasonalThemeService::activeTheme());
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('preasenceSeasonalCanvas');

        // Admin disables seasonal decorations
        $this->actingAs($admin)
            ->put(route('admin.settings.seasonal.update'), [
                'seasonal_decorations_enabled' => '0',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'themes']));

        $this->assertNull(SeasonalThemeService::activeTheme());
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('preasenceSeasonalCanvas');

        // Admin re-enables seasonal decorations
        $this->actingAs($admin)
            ->put(route('admin.settings.seasonal.update'), [
                'seasonal_decorations_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'themes']));

        $this->assertSame('christmas', SeasonalThemeService::activeTheme());
    }
}
