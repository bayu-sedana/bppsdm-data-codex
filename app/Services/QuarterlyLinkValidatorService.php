<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class QuarterlyLinkValidatorService
{
    /** @var array<string, array<int, string>> */
    public const LINK_COLUMNS = [
        'KELOMPOK_DISULUH' => ['link_profil', 'link_pengesahan', 'link_piagam'],
    ];

    /** @return array<int, string> */
    public function columnsFor(string $namaData): array
    {
        return self::LINK_COLUMNS[$namaData] ?? [];
    }

    /**
     * Memastikan setiap kolom tautan terisi URL valid dan tidak ada tautan yang
     * dipakai lebih dari sekali, baik dalam satu baris maupun satu dataset.
     *
     * @param  array<int, array<string, string|null>>  $rows
     * @param  array<int, int>  $rowNumbers
     */
    public function assertValid(string $namaData, array $rows, array $rowNumbers): void
    {
        $columns = $this->columnsFor($namaData);

        if ($columns === []) {
            return;
        }

        /** @var array<string, array{row: int, column: string}> $seen */
        $seen = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $rowNumbers[$index] ?? $index + 1;
            /** @var array<string, string> $rowLinks */
            $rowLinks = [];

            foreach ($columns as $column) {
                $value = trim((string) ($row[$column] ?? ''));

                if ($value === '') {
                    throw new DomainException("Sheet {$namaData} baris {$rowNumber} kolom {$column}: wajib diisi dengan tautan (URL) yang dapat diakses.");
                }

                if (! $this->isHttpUrl($value)) {
                    throw new DomainException("Sheet {$namaData} baris {$rowNumber} kolom {$column}: harus berupa tautan (URL) valid dan diawali http:// atau https://.");
                }

                foreach ($rowLinks as $otherColumn => $otherValue) {
                    if ($otherValue === $value) {
                        throw new DomainException("Sheet {$namaData} baris {$rowNumber} kolom {$column}: tautan tidak boleh sama dengan kolom {$otherColumn} pada baris yang sama.");
                    }
                }

                if (isset($seen[$value])) {
                    $previous = $seen[$value];
                    throw new DomainException("Sheet {$namaData} baris {$rowNumber} kolom {$column}: tautan duplikat dengan baris {$previous['row']} kolom {$previous['column']}; setiap tautan hanya boleh dipakai satu kali dalam satu dataset.");
                }

                $rowLinks[$column] = $value;
                $seen[$value] = ['row' => $rowNumber, 'column' => $column];
            }
        }
    }

    /**
     * Memastikan seluruh tautan unik pada dataset dapat diakses melalui HTTP.
     *
     * @param  array<int, array<string, string|null>>  $rows
     * @param  array<int, int>  $rowNumbers
     */
    public function assertReachable(string $namaData, array $rows, array $rowNumbers): void
    {
        $columns = $this->columnsFor($namaData);

        if ($columns === [] || ! config('services.link_check.enabled', true)) {
            return;
        }

        /** @var array<string, array{row: int, column: string}> $targets */
        $targets = [];

        foreach ($rows as $index => $row) {
            foreach ($columns as $column) {
                $url = trim((string) ($row[$column] ?? ''));

                if ($url !== '' && ! isset($targets[$url])) {
                    $targets[$url] = ['row' => $rowNumbers[$index] ?? $index + 1, 'column' => $column];
                }
            }
        }

        if ($targets === []) {
            return;
        }

        $failures = [];
        $concurrency = max(1, (int) config('services.link_check.concurrency', 10));
        $chunkSize = max($concurrency * 5, 25);

        foreach (array_chunk($targets, $chunkSize, true) as $chunk) {
            $statuses = $this->requestLinks(array_keys($chunk), $concurrency);

            foreach ($chunk as $url => $target) {
                $status = $statuses[$url] ?? null;

                if ($status !== null && $status >= 200 && $status < 400) {
                    continue;
                }

                $fallback = $this->requestStatus($url);

                if ($fallback !== null && $fallback >= 200 && $fallback < 400) {
                    continue;
                }

                $finalStatus = $fallback ?? $status;
                $reason = $finalStatus === null
                    ? 'tidak dapat diakses (koneksi gagal)'
                    : "tidak dapat diakses (HTTP {$finalStatus})";

                $failures[] = "Sheet {$namaData} baris {$target['row']} kolom {$target['column']}: {$reason}.";
            }
        }

        if ($failures !== []) {
            $message = implode(' ', array_slice($failures, 0, 5));

            if (count($failures) > 5) {
                $message .= ' dan '.(count($failures) - 5).' tautan lainnya.';
            }

            throw new DomainException($message);
        }
    }

    private function isHttpUrl(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        $host = (string) parse_url($value, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && $host !== '';
    }

    /**
     * @param  array<int, string>  $urls
     * @return array<string, int|null> status HTTP, atau null bila koneksi gagal
     */
    private function requestLinks(array $urls, int $concurrency): array
    {
        $connectTimeout = (int) config('services.link_check.connect_timeout', 5);
        $timeout = (int) config('services.link_check.timeout', 10);
        $userAgent = $this->userAgent();

        try {
            $responses = Http::pool(function (Pool $pool) use ($urls, $connectTimeout, $timeout, $userAgent): void {
                foreach ($urls as $index => $url) {
                    $pool->as((string) $index)
                        ->withUserAgent($userAgent)
                        ->connectTimeout($connectTimeout)
                        ->timeout($timeout)
                        ->head($url);
                }
            }, $concurrency);
        } catch (Throwable) {
            return array_fill_keys($urls, null);
        }

        $statuses = [];

        foreach ($urls as $index => $url) {
            $result = $responses[(string) $index] ?? $responses[$index] ?? null;
            $statuses[$url] = $result instanceof Response ? $result->status() : null;
        }

        return $statuses;
    }

    private function requestStatus(string $url): ?int
    {
        try {
            $response = Http::withUserAgent($this->userAgent())
                ->connectTimeout((int) config('services.link_check.connect_timeout', 5))
                ->timeout((int) config('services.link_check.timeout', 10))
                ->get($url);

            return $response->status();
        } catch (Throwable) {
            return null;
        }
    }

    private function userAgent(): string
    {
        return (string) config('services.link_check.user_agent', config('app.name').' Link Checker');
    }
}
