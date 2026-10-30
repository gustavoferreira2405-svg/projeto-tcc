<?php

namespace Tests\Unit;

use App\Support\ConteudoDaEtiqueta;
use PHPUnit\Framework\TestCase;

class ConteudoDaEtiquetaTest extends TestCase
{
    /** @return array<string, list<array<string, mixed>>> */
    private function exemplos(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/../Fixtures/etiquetas.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_interpreta_os_exemplos_que_a_tela_tambem_usa(): void
    {
        foreach ($this->exemplos()['interpretar'] as $exemplo) {
            $this->assertSame($exemplo['resultado'], ConteudoDaEtiqueta::interpretar($exemplo['texto']), $exemplo['descricao']);
        }
    }

    public function test_monta_o_conteudo_e_le_de_volta(): void
    {
        foreach ($this->exemplos()['montar'] as $exemplo) {
            $conteudo = ConteudoDaEtiqueta::montar($exemplo['empresa_id'], $exemplo['codigo']);

            $this->assertSame($exemplo['conteudo'], $conteudo, $exemplo['descricao']);
            $this->assertSame(
                ['empresa_id' => $exemplo['empresa_id'], 'codigo' => $exemplo['codigo'], 'tipo' => $exemplo['tipo']],
                ConteudoDaEtiqueta::interpretar($conteudo),
                $exemplo['descricao'],
            );
        }
    }

    public function test_conteudo_cabe_no_modo_alfanumerico_do_qr_code(): void
    {
        foreach ($this->exemplos()['montar'] as $exemplo) {
            $this->assertMatchesRegularExpression(
                '/^[0-9A-Z:-]+$/',
                ConteudoDaEtiqueta::montar($exemplo['empresa_id'], $exemplo['codigo']),
                $exemplo['descricao'],
            );
        }
    }
}
