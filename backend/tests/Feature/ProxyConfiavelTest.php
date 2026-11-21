<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyConfiavelTest extends TestCase
{
    use RefreshDatabase;

    private const COM_PROXY = ['test_com_a_variavel_o_ip_e_o_https_vem_do_proxy'];

    protected function setUp(): void
    {
        if (in_array($this->name(), self::COM_PROXY, true)) {
            $this->definirProxies('*');
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->definirProxies(null);
    }

    private function definirProxies(?string $valor): void
    {
        if ($valor === null) {
            putenv('TRUSTED_PROXIES');
            unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);

            return;
        }

        putenv("TRUSTED_PROXIES={$valor}");
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = $valor;
    }

    private function entrarPorUmProxy(): AuditLog
    {
        $gerente = User::factory()->gerente()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->postJson('/api/auth/login', ['email' => $gerente->email, 'password' => 'password'])
            ->assertOk();

        return AuditLog::query()->where('acao', 'login')->latest('id')->firstOrFail();
    }

    public function test_sem_a_variavel_o_cabecalho_do_proxy_e_ignorado(): void
    {
        $this->assertSame('10.0.0.5', $this->entrarPorUmProxy()->ip);
    }

    public function test_com_a_variavel_o_ip_e_o_https_vem_do_proxy(): void
    {
        $this->assertSame('203.0.113.9', $this->entrarPorUmProxy()->ip);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/up')
            ->assertOk();
        $this->assertTrue(request()->secure());
    }
}
