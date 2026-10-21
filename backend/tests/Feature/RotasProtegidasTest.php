<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Rotas;
use Tests\TestCase;

class RotasProtegidasTest extends TestCase
{
    private const SEM_PERMISSAO_PROPRIA = [
        'GET api/auth/me',
        'POST api/auth/logout',
        'PUT api/auth/senha',
        'PUT api/auth/perfil',
        'GET api/empresa',
    ];

    /** @return list<Route> */
    private function rotasComLogin(): array
    {
        return array_values(array_filter(
            Rotas::getRoutes()->getRoutes(),
            fn (Route $rota) => str_starts_with($rota->uri(), 'api/') && in_array('auth:sanctum', $rota->gatherMiddleware(), true),
        ));
    }

    private function descrever(Route $rota): string
    {
        return collect($rota->methods())->reject(fn (string $metodo) => $metodo === 'HEAD')->first().' '.$rota->uri();
    }

    public function test_toda_rota_com_login_tem_permissao_que_existe_na_matriz(): void
    {
        $matriz = config('permissoes');
        $semPermissao = [];

        foreach ($this->rotasComLogin() as $rota) {
            $descricao = $this->descrever($rota);
            $permissoes = collect($rota->gatherMiddleware())
                ->filter(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'permissao:'))
                ->map(fn (string $middleware) => substr($middleware, strlen('permissao:')));

            if ($permissoes->isEmpty()) {
                $semPermissao[] = $descricao;

                continue;
            }

            foreach ($permissoes as $permissao) {
                [$recurso, $acao] = explode('.', $permissao, 2);
                $this->assertArrayHasKey($acao, $matriz[$recurso] ?? [], "{$descricao} usa {$permissao}, que não está em config/permissoes.php");
            }
        }

        $this->assertEqualsCanonicalizing(self::SEM_PERMISSAO_PROPRIA, $semPermissao);
    }

    public function test_cada_rota_de_opcoes_tem_a_sua_linha(): void
    {
        $esperado = [
            'GET api/produtos/opcoes' => 'opcoes.produtos',
            'GET api/materias-primas/opcoes' => 'opcoes.materias_primas',
            'GET api/fornecedores/opcoes' => 'opcoes.fornecedores',
            'GET api/clientes/opcoes' => 'opcoes.clientes',
            'GET api/recebimentos/opcoes' => 'opcoes.recebimentos',
            'GET api/lotes/opcoes' => 'opcoes.lotes',
        ];

        $encontrado = collect($this->rotasComLogin())
            ->filter(fn (Route $rota) => preg_match('#^api/[^/]+/opcoes$#', $rota->uri()) === 1)
            ->mapWithKeys(fn (Route $rota) => [
                $this->descrever($rota) => collect($rota->gatherMiddleware())
                    ->first(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'permissao:')),
            ])
            ->map(fn (?string $middleware) => $middleware ? substr($middleware, strlen('permissao:')) : null)
            ->all();

        $this->assertEquals($esperado, $encontrado);
    }
}
