<?php

namespace Tests\Unit;

use App\Support\NikNormalizer;
use PHPUnit\Framework\TestCase;

class NikNormalizerTest extends TestCase
{
    public function test_ascii_apostrophe_is_removed(): void
    {
        $this->assertSame('5108010507790011', NikNormalizer::normalize("'5108010507790011"));
    }

    public function test_typographic_apostrophe_is_removed(): void
    {
        $this->assertSame('5108010507790011', NikNormalizer::normalize('’5108010507790011'));
        $this->assertSame('5108010507790011', NikNormalizer::normalize('‘5108010507790011'));
    }

    public function test_multiple_leading_characters_are_removed(): void
    {
        $this->assertSame('5108010507790011', NikNormalizer::normalize("  ''5108010507790011"));
        $this->assertSame('5108010507790011', NikNormalizer::normalize("`´'5108010507790011"));
    }

    public function test_invisible_spaces_are_removed(): void
    {
        $this->assertSame('5108010507790011', NikNormalizer::normalize("\u{00A0}5108010507790011"));
        $this->assertSame('5108010507790011', NikNormalizer::normalize("\u{FEFF}5108010507790011"));
        $this->assertSame('5108010507790011', NikNormalizer::normalize("\u{200B}5108010507790011"));
    }

    public function test_clean_value_is_unchanged(): void
    {
        $this->assertSame('5108010507790011', NikNormalizer::normalize('5108010507790011'));
        $this->assertSame('5108010507790011', NikNormalizer::normalize('  5108010507790011  '));
    }

    public function test_empty_value_stays_empty(): void
    {
        $this->assertSame('', NikNormalizer::normalize(''));
        $this->assertSame('', NikNormalizer::normalize(null));
        $this->assertSame('', NikNormalizer::normalize("  '  "));
    }

    public function test_only_leading_characters_are_removed(): void
    {
        $this->assertSame("5108'010507790011", NikNormalizer::normalize("5108'010507790011"));
    }

    public function test_nik_column_detection(): void
    {
        $this->assertTrue(NikNormalizer::isNikColumn('nik'));
        $this->assertTrue(NikNormalizer::isNikColumn('nik_ketua_kelompok'));
        $this->assertTrue(NikNormalizer::isNikColumn('nik_kepala_keluarga'));
        $this->assertTrue(NikNormalizer::isNikColumn('nik_peserta_didik'));

        $this->assertFalse(NikNormalizer::isNikColumn('nama'));
        $this->assertFalse(NikNormalizer::isNikColumn('no_reg_kelompok'));
        $this->assertFalse(NikNormalizer::isNikColumn('nikah'));
        $this->assertFalse(NikNormalizer::isNikColumn('panik'));
    }
}
