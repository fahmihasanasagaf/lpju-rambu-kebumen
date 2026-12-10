<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class RuasJalanDariAlamatTest extends TestCase
{
    public function test_road_name_is_taken_from_the_part_before_the_slash(): void
    {
        $migrasi = require glob(__DIR__.'/../../database/migrations/*fill_ruas_jalan_from_alamat.php')[0];

        $this->assertSame('Jalan Pupus', $migrasi->ruasDariAlamat('Jalan Pupus /Timur SD Adikarso 2/Pas Pertigaan'));
        $this->assertSame('Jalan Desa Mirit', $migrasi->ruasDariAlamat('Jl. Desa Mirit/Depan Balai Desa'));
        $this->assertSame('Jalan Raya Logandu-Kebakalan', $migrasi->ruasDariAlamat('JLN. RAYA LOGANDU -KEBAKALAN/Tiang 3'));
        $this->assertSame('Jalan Karangduwur Wetan', $migrasi->ruasDariAlamat('Jln Karangduwur Wetan, Rt 02/Rumah Pak A'));
        $this->assertSame("Jalan Hasyim Asy'ari", $migrasi->ruasDariAlamat("Jalan hasyim asy'ari (depan sd n 1 selang/x"));
        $this->assertSame('Jalan Desa Makam Puguh', $migrasi->ruasDariAlamat('Jalan Desa Makam Puguh.RT01/x'));
        $this->assertSame('Jalan Raya Sruweng Pandansari', $migrasi->ruasDariAlamat('Jalan Raya Sruweng Pandansari Depan Toko Bu Roso/x'));
        $this->assertSame('Jalan Raya Prembun', $migrasi->ruasDariAlamat('Jl. Raya Prembun'));
        $this->assertSame('Jalan Karang Bolong', $migrasi->ruasDariAlamat('JALAN KARANG BOLONG RT 02 RW 04'));
        $this->assertNull($migrasi->ruasDariAlamat('RT 01/Rumah Pak B'));
        $this->assertNull($migrasi->ruasDariAlamat('Jalan/RT 01'));
    }
}
