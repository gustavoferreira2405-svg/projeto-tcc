<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Rotas;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LimitesPorMinutoTest extends TestCase
{
    use RefreshDatabase;

    public function test_esgotar_o_limite_de_uma_rota_nao_bloqueia_as_outras(): void
    {
        $gerente = User::factory()->gerente()->create();
        $pedir = fn (string $metodo, string $caminho): TestResponse => $this->actingAs($gerente, 'sanctum')->json($metodo, $caminho);

        $rotas = [
            'troca de senha' => [6, fn () => $pedir('PUT', '/api/auth/senha')],
            'leitura da NF-e' => [30, fn () => $pedir('POST', '/api/recebimentos/nfe/leitura')],
            'PDF da rastreabilidade' => [20, fn () => $pedir('GET', '/api/rastreabilidade/lote/XYZ-00000000-000/pdf')],
            'PDF do resumo do período' => [20, fn () => $pedir('GET', '/api/relatorios/periodo/pdf?data_inicio=ontem')],
            'leitura de etiqueta' => [60, fn () => $pedir('GET', '/api/etiquetas/leitura?uso=lote')],
            'impressão de etiqueta' => [20, fn () => $pedir('GET', '/api/etiquetas/folha')],
        ];

        foreach ($rotas as $nome => [$limite, $pedido]) {
            foreach (range(1, $limite) as $tentativa) {
                $this->assertNotSame(429, $pedido()->status(), "{$nome}, tentativa {$tentativa}, depois de esgotar as rotas anteriores");
            }

            $this->assertSame(429, $pedido()->status(), "{$nome} depois de {$limite} tentativas");
        }
    }

    public function test_rotas_publicas_de_conta_tem_um_contador_para_cada_uma(): void
    {
        $rotas = [
            'cadastro' => '/api/auth/registrar',
            'esqueci a senha' => '/api/auth/esqueci-senha',
            'redefinir a senha' => '/api/auth/redefinir-senha',
        ];

        foreach ($rotas as $nome => $caminho) {
            foreach (range(1, 5) as $tentativa) {
                $this->assertNotSame(429, $this->postJson($caminho)->status(), "{$nome}, tentativa {$tentativa}, depois de esgotar as rotas anteriores");
            }

            $this->assertSame(429, $this->postJson($caminho)->status(), "{$nome} depois de 5 tentativas");
        }
    }

    public function test_toda_rota_com_limite_tem_contador_proprio(): void
    {
        $semNome = collect(Rotas::getRoutes()->getRoutes())
            ->filter(fn (Route $rota) => str_starts_with($rota->uri(), 'api/'))
            ->flatMap(fn (Route $rota) => collect($rota->gatherMiddleware())
                ->filter(fn ($middleware) => is_string($middleware) && preg_match('/^throttle:\d+,\d+$/', $middleware) === 1)
                ->map(fn (string $middleware) => "{$rota->uri()} ({$middleware})"))
            ->values()
            ->all();

        $this->assertSame([], $semNome, 'Rotas com limite por minuto sem nome de contador dividem a contagem entre si.');
    }
}
