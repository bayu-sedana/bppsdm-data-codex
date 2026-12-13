<?php

namespace Tests\Unit;

use App\Services\WilayahValidatorService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WilayahValidatorServiceTest extends TestCase
{
    public static function hierarchyResults(): array
    {
        return [
            'valid hierarchy' => [[true, true, true, true], ['provinsi', 'kab_kota', 'kecamatan', 'desa']],
            'unknown province' => [[false, false, false, false], []],
            'wrong regency' => [[true, false, false, false], ['provinsi']],
            'wrong district' => [[true, true, false, false], ['provinsi', 'kab_kota']],
            'wrong village' => [[true, true, true, false], ['provinsi', 'kab_kota', 'kecamatan']],
        ];
    }

    #[DataProvider('hierarchyResults')]
    public function test_analysis_returns_only_hierarchically_matched_normalized_values(array $exists, array $matchedLevels): void
    {
        $normalized = [
            'provinsi' => 'JAWA BARAT',
            'kab_kota' => 'KOTA BANDUNG',
            'kecamatan' => 'COBLONG',
            'desa' => 'DAGO',
        ];
        $query = Mockery::mock(Builder::class);
        DB::shouldReceive('table')->once()->with('master_wilayahs')->andReturn($query);
        foreach ($normalized as $level => $value) {
            $query->shouldReceive('where')->once()->with($level, $value)->andReturnSelf();
        }
        $query->shouldReceive('exists')->times(4)->andReturn(...$exists);

        $result = app(WilayahValidatorService::class)->analyze([
            'provinsi' => ' jawa barat ',
            'kab_kota' => 'kota Bandung',
            'kecamatan' => ' coblong ',
            'desa' => 'dago',
        ]);

        $this->assertSame($normalized, $result['normalized']);
        $this->assertSame(array_intersect_key($normalized, array_flip($matchedLevels)), $result['matched']);
        $this->assertCount(count(array_filter($exists, fn (bool $value): bool => ! $value)), $result['errors']);
    }

    public function test_analysis_without_region_columns_has_no_matches(): void
    {
        DB::shouldReceive('table')->never();
        $this->assertSame([
            'normalized' => [], 'errors' => [], 'matched' => [],
        ], app(WilayahValidatorService::class)->analyze([]));
    }
}
