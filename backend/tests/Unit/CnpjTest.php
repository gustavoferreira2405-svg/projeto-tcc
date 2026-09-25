<?php

namespace Tests\Unit;

use App\Support\Cnpj;
use PHPUnit\Framework\TestCase;

class CnpjTest extends TestCase
{
    public function test_aceita_cnpj_valido_com_ou_sem_mascara(): void
    {
        $this->assertTrue(Cnpj::valido('11.222.333/0001-81'));
        $this->assertTrue(Cnpj::valido('11222333000181'));
    }

    public function test_recusa_digito_verificador_errado(): void
    {
        $this->assertFalse(Cnpj::valido('11.222.333/0001-82'));
        $this->assertFalse(Cnpj::valido('11.222.333/0001-91'));
    }

    public function test_recusa_sequencia_repetida_que_passaria_no_calculo(): void
    {
        $this->assertFalse(Cnpj::valido('00.000.000/0000-00'));
        $this->assertFalse(Cnpj::valido('11111111111111'));
    }

    public function test_recusa_tamanho_errado(): void
    {
        $this->assertFalse(Cnpj::valido('1122233300018'));
        $this->assertFalse(Cnpj::valido(''));
        $this->assertFalse(Cnpj::valido(null));
    }

    public function test_aceita_cnpj_alfanumerico_do_novo_formato(): void
    {
        $this->assertTrue(Cnpj::valido('12.ABC.345/01DE-35'));
        $this->assertFalse(Cnpj::valido('12.ABC.345/01DE-36'));
    }

    public function test_formata_e_limpa(): void
    {
        $this->assertSame('11222333000181', Cnpj::limpar(' 11.222.333/0001-81 '));
        $this->assertSame('11.222.333/0001-81', Cnpj::formatar('11222333000181'));
    }

    public function test_gera_cnpj_que_passa_na_propria_validacao(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertTrue(Cnpj::valido(Cnpj::gerar()));
        }
    }
}
