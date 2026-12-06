<?php

namespace Tests\Feature;

use App\Models\MonthlyPeriod;
use App\Models\User;
use App\Services\MonthlyUploadWindowService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_window_is_open_from_day_one_through_fifteen_without_extension(): void
    {
        $period = MonthlyPeriod::query()->create(['tahun' => 2026, 'bulan' => 10, 'is_extended' => false]);
        $service = app(MonthlyUploadWindowService::class);

        $this->assertTrue($service->status($period, $this->at('2026-10-01 00:00:00'))['is_open']);
        $this->assertTrue($service->status($period, $this->at('2026-10-15 23:59:59'))['is_open']);
        $this->assertFalse($service->status($period, $this->at('2026-10-16 00:00:00'))['is_open']);
    }

    public function test_extension_keeps_window_open_through_day_eighteen_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $period = MonthlyPeriod::query()->create(['tahun' => 2026, 'bulan' => 10, 'is_extended' => false]);
        $service = app(MonthlyUploadWindowService::class);
        $period = $service->extend($period, $admin);

        $this->assertTrue($period->is_extended);
        $this->assertSame($admin->id, $period->extended_by);
        $this->assertTrue($service->status($period, $this->at('2026-10-16 00:00:00'))['is_open']);
        $this->assertTrue($service->status($period, $this->at('2026-10-18 23:59:59'))['is_open']);
        $this->assertFalse($service->status($period, $this->at('2026-10-19 00:00:00'))['is_open']);
    }

    public function test_admin_can_extend_current_period_from_schedule_page(): void
    {
        CarbonImmutable::setTestNow($this->at('2026-10-16 09:00:00'));

        try {
            $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
            $this->actingAs($admin)->get(route('admin.monthly-schedule.index'))
                ->assertOk()
                ->assertSee('Jendela unggah sedang tertutup.');

            $period = MonthlyPeriod::query()->where(['tahun' => 2026, 'bulan' => 10])->firstOrFail();
            $this->actingAs($admin)->post(route('admin.monthly-schedule.extend', $period))
                ->assertRedirect(route('admin.monthly-schedule.index'));

            $this->assertDatabaseHas('monthly_periods', [
                'id' => $period->id,
                'is_extended' => true,
                'extended_by' => $admin->id,
            ]);
            $this->actingAs($admin)->get(route('admin.monthly-schedule.index'))
                ->assertOk()
                ->assertSee('Jendela unggah sedang terbuka.');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_non_admin_cannot_access_schedule_management(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->actingAs($viewer)->get(route('admin.monthly-schedule.index'))->assertForbidden();
    }

    private function at(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, config('app.timezone'));
    }
}
