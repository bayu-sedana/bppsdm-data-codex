<?php

namespace App\Services;

use App\Models\MonthlyPeriod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class MonthlyUploadWindowService
{
    public function period(int $year, int $month): MonthlyPeriod
    {
        return MonthlyPeriod::query()->firstOrCreate(
            ['tahun' => $year, 'bulan' => $month],
            ['is_extended' => false],
        );
    }

    /**
     * @return array{is_open: bool, starts_at: CarbonImmutable, ends_at: CarbonImmutable, remaining_days: int}
     */
    public function status(MonthlyPeriod $period, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now(config('app.timezone'));
        $startsAt = CarbonImmutable::create($period->tahun, $period->bulan, 1, 0, 0, 0, config('app.timezone'));
        $endsAt = $startsAt->day($period->is_extended ? 18 : 15)->endOfDay();
        $isOpen = $at->betweenIncluded($startsAt, $endsAt);

        return [
            'is_open' => $isOpen,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'remaining_days' => $isOpen ? (int) max(0, $at->startOfDay()->diffInDays($endsAt->startOfDay(), false)) : 0,
        ];
    }

    public function extend(MonthlyPeriod $period, User $admin): MonthlyPeriod
    {
        return DB::transaction(function () use ($period, $admin): MonthlyPeriod {
            $lockedPeriod = MonthlyPeriod::query()->lockForUpdate()->findOrFail($period->getKey());
            $lockedPeriod->update([
                'is_extended' => true,
                'extended_by' => $admin->getKey(),
            ]);

            return $lockedPeriod->fresh('extender');
        });
    }
}
