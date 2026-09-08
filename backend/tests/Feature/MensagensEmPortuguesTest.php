<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nenhuma mensagem chega ao operador em ingles.
 *
 * Varias respostas de erro nascem no proprio Laravel, e o padrao delas e o
 * ingles: "No query results for model", "Too Many Attempts", "(and 3 more
 * errors)". Sao justamente as que aparecem no uso errado, que e quando a
 * pessoa mais precisa entender o que aconteceu.
 *
 * Duas dessas mensagens tambem vazavam estrutura interna: a de registro nao
 * encontrado citava a classe do model (App\Models\Lote) para quem so digitou
 * um codigo de lote errado.
 */
class MensagensEmPortuguesTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): User
    {
        return User::factory()->gestor()->create();
    }

    /**
     * O caso que motivou esta varredura: consultar um lote inexistente na
     * rastreabilidade devolvia "No query results for model [App\Models\Lote]".
     */
    public function test_registro_inexistente_responde_em_portugues(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')
            ->getJson('/api/rastreabilidade/lote/CODIGO-QUE-NAO-EXISTE')
            ->assertStatus(404);

        $this->assertStringContainsString('não encontrado', $resposta->json('message'));
    }

    /** A mensagem nao pode revelar a classe do model a quem sondar a API. */
    public function test_registro_inexistente_nao_expoe_estrutura_interna(): void
    {
        $corpo = $this->actingAs($this->gestor(), 'sanctum')
            ->getJson('/api/lotes/999999')
            ->assertStatus(404)
            ->getContent();

        foreach (['App\\Models', 'No query results', 'Eloquent', 'vendor'] as $vazamento) {
            $this->assertStringNotContainsString($vazamento, $corpo);
        }
    }

    public function test_endereco_inexistente_responde_em_portugues(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')
            ->getJson('/api/rota-que-nao-existe')
            ->assertStatus(404);

        $this->assertStringContainsString('não encontrado', $resposta->json('message'));
        $this->assertStringNotContainsString('could not be found', $resposta->getContent());
    }

    /**
     * Modulos derivados recusam escrita. A mensagem do 405 tambem vinha em
     * ingles.
     */
    public function test_metodo_nao_permitido_responde_em_portugues(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/indicadores', [])
            ->assertStatus(405);

        $this->assertStringContainsString('não é permitida', $resposta->json('message'));
    }

    public function test_sem_token_responde_em_portugues(): void
    {
        $resposta = $this->getJson('/api/indicadores')->assertStatus(401);

        $this->assertStringContainsString('Não autenticado', $resposta->json('message'));
        $this->assertStringNotContainsString('Unauthenticated', $resposta->getContent());
    }

    /**
     * O resumo de varios erros de validacao vinha meio em portugues e meio em
     * ingles: "O campo produto é obrigatório. (and 3 more errors)".
     */
    public function test_resumo_de_varios_erros_vem_todo_em_portugues(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', [])
            ->assertStatus(422);

        $mensagem = $resposta->json('message');

        $this->assertStringContainsString('e mais', $mensagem);
        $this->assertStringNotContainsString('more error', $mensagem);
        $this->assertStringNotContainsString('and ', $mensagem);
    }

    /** O limite de tentativas do login respondia "Too Many Attempts.". */
    public function test_limite_de_tentativas_responde_em_portugues(): void
    {
        $credenciais = ['email' => 'ninguem@exemplo.com', 'password' => 'errada'];

        // O limite e de seis por minuto; a setima ja deve ser barrada.
        for ($i = 0; $i < 7; $i++) {
            $resposta = $this->postJson('/api/auth/login', $credenciais);
        }

        $resposta->assertStatus(429);

        $this->assertStringContainsString('Tentativas demais', $resposta->json('message'));
        $this->assertStringNotContainsString('Too Many Attempts', $resposta->getContent());
    }

    /** Erro de validacao de campo unico continua em portugues. */
    public function test_validacao_de_campo_responde_em_portugues(): void
    {
        $lote = Lote::factory()->create();

        $resposta = $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', ['quantidade_produzida' => -1])
            ->assertStatus(422);

        $erros = $resposta->json('errors');

        foreach ($erros as $campo => $mensagens) {
            foreach ($mensagens as $mensagem) {
                $this->assertStringNotContainsString('The ', $mensagem, "Campo {$campo} em ingles");
                $this->assertStringNotContainsString(' field ', $mensagem, "Campo {$campo} em ingles");
                $this->assertStringNotContainsString('must be', $mensagem, "Campo {$campo} em ingles");
            }
        }
    }
}
