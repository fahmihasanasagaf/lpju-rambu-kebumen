<?php

namespace Tests\Unit;

use App\Services\NamaJalanService;
use PHPUnit\Framework\TestCase;

class RuasJalanDikenalTest extends TestCase
{
    public function test_typed_road_names_are_tidied(): void
    {
        $this->assertSame('Jalan Daendels', NamaJalanService::rapikan('jalan daendels'));
        $this->assertSame('Jalan Pemuda', NamaJalanService::rapikan('JLN. PEMUDA'));
        $this->assertSame('Jalan HM Sarbini', NamaJalanService::rapikan('Jl HM Sarbini'));
        $this->assertSame('Gang Semeru', NamaJalanService::rapikan('Gang Semeru'));
        $this->assertNull(NamaJalanService::rapikan('  '));
    }

    public function test_bare_location_becomes_a_road_only_when_known_in_the_same_kecamatan(): void
    {
        $migrasi = require glob(__DIR__.'/../../database/migrations/*fill_ruas_jalan_from_known_roads.php')[0];
        $dikenal = ['tentara pelajar' => 'Jalan Tentara Pelajar', 'desa waluyo' => 'Jalan Desa Waluyo'];

        $this->assertSame('Jalan Tentara Pelajar', $migrasi->ruasUntuk('TENTARA PELAJAR', $dikenal, []));
        $this->assertSame('Jalan Daendels', $migrasi->ruasUntuk('DAENDELS ', [], ['daendels' => 'Jalan Daendels']));
        $this->assertNull($migrasi->ruasUntuk('Desa Waluyo', $dikenal, []));
        $this->assertNull($migrasi->ruasUntuk('Bojong', $dikenal, []));
    }
}
