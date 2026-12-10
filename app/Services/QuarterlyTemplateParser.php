<?php

namespace App\Services;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class QuarterlyTemplateParser
{
    /** @var array<string, array<int, string>> */
    public const STANDARD_COLUMNS = [
        'KELOMPOK_DISULUH' => [
            'no', 'no_balai', 'satminkal', 'provinsi', 'kab_kota', 'nama_kelompok', 'ketua_kelompok',
            'nik_ketua_kelompok', 'kelamin_ketua_kelompok', 'kelas_kelompok', 'no_reg_kelompok',
            'bidang_usaha', 'jumlah_l', 'jumlah_p', 'jumlah_total', 'alamat_jalan', 'alamat_desa',
            'alamat_kecamatan', 'nama_penyuluh', 'no_telp_penyuluh', 'jenjang_penyuluh', 'link_profil',
            'link_pengesahan', 'link_piagam',
        ],
        'MASYARAKAT_DILATIH' => [
            'no', 'penyelenggara', 'nama', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
            'pendidikan_terakhir', 'telepon', 'alamat', 'provinsi', 'kab_kota', 'bidang_pelatihan',
            'jenis_pelatihan', 'dukungan_program', 'nama_pelatihan', 'tanggal_pelatihan', 'no_sertifikat',
            'link_sertifikat', 'no_kusuka', 'metode_pelatihan',
        ],
        'PESERTA_DIDIK' => [
            'nama', 'angkatan', 'tingkat', 'status', 'lokasi', 'tanggal_sk_do_tanggal_sk_skorsing',
            'tanggal_sk_aktif_kembali_tanggal_masuk_setelah_skorsing', 'nit_nis', 'tempat_lahir',
            'tanggal_lahir', 'jenis_kelamin', 'agama', 'address', 'desa_kel', 'kecamatan', 'provinsi',
            'kota_kab', 'kode_pos', 'phone1', 'satuan_pendidikan', 'kampus_induk', 'prodi', 'prodi_sh',
            'prodi_comb', 'tahun_lulus', 'level', 'jenjang', 'asal_sekolah', 'asal_usul', 'nama_ayah',
            'nama_ibu', 'alamat_ortu', 'desa_kel_2', 'kecamatan3', 'kabupaten_kota', 'kode_pos5', 'telp',
            'pekerjaan_ayah', 'pekerjaan_ibu', 'nik_kepala_keluarga', 'nomor_kusuka', 'nama_pemilik_kusuka',
            'hubungan_pemilik_kusuka_dengan_peserta_didik', 'nama_wali_apabila_kk_tidak_bersama_orangtua',
            'pekerjaan_wali', 'nik_peserta_didik', 'nisn',
        ],
    ];

    /**
     * Kolom desa/kecamatan yang diisi manual pada template hasil generate.
     * Provinsi dan kabupaten/kota tetap memakai dropdown dari Tabel Source.
     *
     * @var array<int, string>
     */
    public const MANUAL_WILAYAH_COLUMNS = [
        'kecamatan', 'kecamatan3', 'alamat_kecamatan',
        'desa', 'desa_kel', 'desa_kel_2', 'alamat_desa',
    ];

    /**
     * @return array{nama_data: string, title: string, number_row: int, columns: array<int, string>, references: array<string, array<int, string>>}
     */
    public function parse(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('File template tidak ditemukan.');
        }

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(false);
            $workbook = $reader->load($path);
        } catch (\Throwable $exception) {
            throw new RuntimeException('File Excel tidak dapat dibaca: '.$exception->getMessage(), previous: $exception);
        }

        try {
            $visibleSheets = array_values(array_filter(
                $workbook->getAllSheets(),
                fn (Worksheet $sheet): bool => $sheet->getSheetState() === Worksheet::SHEETSTATE_VISIBLE,
            ));

            if (count($visibleSheets) !== 1) {
                throw new RuntimeException('Template triwulanan harus memiliki tepat satu sheet data yang visible.');
            }

            return $this->parseSheet($visibleSheets[0]);
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    /**
     * @return array{nama_data: string, title: string, number_row: int, columns: array<int, string>, references: array<string, array<int, string>>}
     */
    private function parseSheet(Worksheet $sheet): array
    {
        $namaData = $this->datasetCode($sheet->getTitle());
        $title = trim((string) $sheet->getCell('A1')->getFormattedValue());
        $period = trim((string) $sheet->getCell('A2')->getFormattedValue());

        if ($title === '' || $period === '') {
            throw new RuntimeException('Judul baris 1 dan periode baris 2 wajib terisi.');
        }

        if (! $this->isRowEmpty($sheet, 3)) {
            throw new RuntimeException('Baris 3 harus kosong.');
        }

        [$numberRow, $dataColumnCount] = $this->findNumberRow($sheet);
        $separatorColumn = $dataColumnCount + 1;
        if (trim((string) $sheet->getCell([$separatorColumn, $numberRow])->getFormattedValue()) !== '') {
            throw new RuntimeException('Tabel Data dan Tabel Source harus dipisahkan tepat satu kolom kosong.');
        }

        $columns = self::STANDARD_COLUMNS[$namaData] ?? $this->genericColumns($sheet, $dataColumnCount);
        if (count($columns) !== $dataColumnCount) {
            throw new RuntimeException("Dataset {$namaData} harus memiliki ".count($columns)." kolom data, ditemukan {$dataColumnCount}.");
        }

        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $sourceMap = [];
        $sourceColumnCount = 0;

        for ($column = $separatorColumn + 1; $column <= $highestColumnIndex; $column++) {
            $ordinal = filter_var($sheet->getCell([$column, $numberRow])->getFormattedValue(), FILTER_VALIDATE_INT);
            if ($ordinal === false || $ordinal < 1 || $ordinal > $dataColumnCount) {
                throw new RuntimeException('Setiap kolom Tabel Source harus menunjuk nomor kolom data yang valid.');
            }

            $sourceColumnCount++;
            $sourceMap[$column] = $columns[$ordinal - 1];
        }

        if ($sourceColumnCount === 0) {
            throw new RuntimeException('Tabel Source tidak ditemukan setelah kolom pemisah.');
        }

        $references = $this->readSourceReferences($sheet, $sourceMap, $numberRow + 1);

        return [
            'nama_data' => $namaData,
            'title' => $title,
            'number_row' => $numberRow,
            'columns' => $columns,
            'references' => $references,
        ];
    }

    /** @return array{int, int} */
    private function findNumberRow(Worksheet $sheet): array
    {
        foreach (range(4, 6) as $row) {
            $count = 0;
            for ($column = 1; ; $column++) {
                $value = trim((string) $sheet->getCell([$column, $row])->getFormattedValue());
                if ($value !== (string) ($column)) {
                    break;
                }
                $count++;
            }

            if ($count > 0) {
                return [$row, $count];
            }
        }

        throw new RuntimeException('Baris nomor urut kolom data tidak ditemukan pada baris 4–6.');
    }

    /** @return array<int, string> */
    private function genericColumns(Worksheet $sheet, int $count): array
    {
        $columns = [];

        for ($column = 1; $column <= $count; $column++) {
            $header = trim((string) $sheet->getCell([$column, 4])->getFormattedValue());
            if ($header === '') {
                $header = trim((string) $sheet->getCell([$column, 5])->getFormattedValue());
            }

            $name = Str::of($header)->ascii()->snake()->lower()->toString();
            $columns[] = $name !== '' ? $name : 'kolom_'.$column;
        }

        if (count(array_unique($columns)) !== count($columns)) {
            throw new RuntimeException('Nama kolom data harus unik.');
        }

        return $columns;
    }

    /**
     * @param  array<int, string>  $sourceMap
     * @return array<string, array<int, string>>
     */
    private function readSourceReferences(Worksheet $sheet, array $sourceMap, int $startRow): array
    {
        $firstColumn = array_key_first($sourceMap);
        $lastColumn = array_key_last($sourceMap);
        $references = [];
        foreach (array_unique($sourceMap) as $columnName) {
            $references[$columnName] = [];
        }

        $highestRow = $sheet->getHighestDataRow();
        $blankRows = 0;

        for ($chunkStart = $startRow; $chunkStart <= $highestRow; $chunkStart += 1000) {
            $chunkEnd = min($chunkStart + 999, $highestRow);
            $range = Coordinate::stringFromColumnIndex($firstColumn).$chunkStart.':'.Coordinate::stringFromColumnIndex($lastColumn).$chunkEnd;
            $rows = $sheet->rangeToArray($range, null, false, true, false);

            foreach ($rows as $row) {
                $hasValue = false;
                foreach ($sourceMap as $column => $columnName) {
                    $value = trim((string) ($row[$column - $firstColumn] ?? ''));
                    if ($value !== '') {
                        $references[$columnName][$value] = true;
                        $hasValue = true;
                    }
                }

                $blankRows = $hasValue ? 0 : $blankRows + 1;
                if ($blankRows >= 100) {
                    break 2;
                }
            }
        }

        return array_map(fn (array $values): array => array_keys($values), $references);
    }

    private function datasetCode(string $sheetName): string
    {
        $code = Str::of($sheetName)->ascii()->upper()->replaceMatches('/[^A-Z0-9]+/', '_')->trim('_')->toString();
        if ($code === '' || mb_strlen($code) > 100) {
            throw new RuntimeException('Nama sheet data tidak dapat digunakan sebagai kode dataset.');
        }

        return $code;
    }

    private function isRowEmpty(Worksheet $sheet, int $row): bool
    {
        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        for ($column = 1; $column <= $highestColumnIndex; $column++) {
            if (trim((string) $sheet->getCell([$column, $row])->getFormattedValue()) !== '') {
                return false;
            }
        }

        return true;
    }
}
