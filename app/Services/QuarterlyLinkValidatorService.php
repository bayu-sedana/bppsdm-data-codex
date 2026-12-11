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
     * Memeriksa tautan satu baris dan mengembalikan seluruh kesalahannya tanpa
     * melempar exception. $seen dipakai lintas baris untuk mendeteksi tautan
     * yang dipakai lebih dari sekali dalam satu dataset.
     *
     * @param  array<string, string|null>  $row
     * @param  array<string, array{row: int, column: string}>  $seen
     * @return array<int, string>
     */
    public function errors(string $namaData, array $row, int $rowNumber, array &$seen): array
    {
        $columns = $this->columnsFor($namaData);

        if ($columns === []) {
            return [];
        }

        $errors = [];
        /** @var array<string, string> $rowLinks */
        $rowLinks = [];

        foreach ($columns as $column) {
            $value = trim((string) ($row[$column] ?? ''));

            if ($value === '') {
                $errors[] = "kolom {$column}: wajib diisi dengan tautan (URL) yang dapat diakses";

                continue;
            }

            if (! $this->isHttpUrl($value)) {
                $errors[] = "kolom {$column}: harus berupa tautan (URL) valid dan diawali http:// atau https://";

                continue;
            }

            $sameRowDuplicate = false;
            foreach ($rowLinks as $otherColumn => $otherValue) {
                if ($otherValue === $value) {
                    $errors[] = "kolom {$column}: tautan tidak boleh sama dengan kolom {$otherColumn} pada baris yang sama";
                    $sameRowDuplicate = true;
                }
            }

            if (! $sameRowDuplicate && isset($seen[$value])) {
                $previous = $seen[$value];
                $errors[] = "kolom {$column}: tautan duplikat dengan baris {$previous['row']} kolom {$previous['column']}";
            }

            $rowLinks[$column] = $value;
            $seen[$value] ??= ['row' => $rowNumber, 'column' => $column];
        }

        return $errors;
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
        $seen = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $rowNumbers[$index] ?? $index + 1;
            $errors = $this->errors($namaData, $row, $rowNumber, $seen);

            if ($errors !== []) {
                throw new DomainException("Sheet {$namaData} baris {$rowNumber} {$errors[0]}.");
            }
        }
    }

    /**
     * Memeriksa keterjangkauan sekumpulan URL dan mengembalikan status final
     * per URL. Nilai null berarti koneksi gagal.
     *
     * @param  array<int, string>  $urls
     * @return array<string, int|null>
     */
    public function checkUrls(array $urls): array
    {
        $urls = array_values(array_unique($urls));

        if ($urls === []) {
            return [];
        }

        $concurrency = max(1, (int) config('services.link_check.concurrency', 10));
        $chunkSize = max($concurrency * 5, 25);
        $result = [];

        foreach (array_chunk($urls, $chunkSize) as $chunk) {
            $statuses = $this->requestLinks($chunk, $concurrency);

            foreach ($chunk as $url) {
                $status = $statuses[$url] ?? null;

                if ($this->isReachable($status)) {
                    $result[$url] = $status;

                    continue;
                }

                $fallback = $this->requestStatus($url);
                $result[$url] = $this->isReachable($fallback) ? $fallback : ($fallback ?? $status);
            }
        }

        return $result;
    }

    public function isReachable(?int $status): bool
    {
        return $status !== null && $status >= 200 && $status < 400;
    }

    public function isHttpUrl(string $value): bool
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
