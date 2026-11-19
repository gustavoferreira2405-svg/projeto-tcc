<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\User;
use App\Support\CamposDaAuditoria;
use App\Support\EmpresaAtual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditoriaService
{
    public function __construct(private readonly Request $request) {}

    public function registrarLogin(User $usuario): void
    {
        $this->registrar('login', 'User', $usuario->id, usuario: $usuario);
    }

    public function registrarFalhaDeLogin(string $email, ?User $usuario, string $motivo): void
    {
        if (! $usuario) {
            Log::warning('Tentativa de login com e-mail não cadastrado.', ['email' => $email, 'ip' => $this->request->ip()]);

            return;
        }

        $this->registrar('login_falhou', 'User', $usuario->id, novos: ['email' => $email, 'motivo' => $motivo], usuario: $usuario);
    }

    public function registrarLogout(User $usuario): void
    {
        $this->registrar('logout', 'User', $usuario->id, usuario: $usuario);
    }

    public function registrarAberturaDeConta(User $usuario): void
    {
        $empresa = $usuario->empresa;

        $this->registrar('criou', 'Empresa', $empresa?->id, novos: $empresa?->attributesToArray(), usuario: $usuario);
        $this->registrar('criou', 'User', $usuario->id, novos: $usuario->attributesToArray(), usuario: $usuario);
    }

    /** @param  list<array<string, mixed>>  $conferencia */
    public function registrarCriacao(Model $modelo, array $conferencia = []): void
    {
        $this->registrar(
            'criou',
            class_basename($modelo),
            $modelo->getKey(),
            novos: $this->comConferencia($this->retrato($modelo), $conferencia),
        );
    }

    /**
     * @param  array<string, mixed>  $anteriores
     * @param  list<array<string, mixed>>  $conferencia
     */
    public function registrarAtualizacao(Model $modelo, array $anteriores, array $conferencia = []): void
    {
        $this->registrar(
            'atualizou',
            class_basename($modelo),
            $modelo->getKey(),
            anteriores: $anteriores,
            novos: $this->comConferencia($this->retrato($modelo), $conferencia),
        );
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<array<string, mixed>>  $conferencia
     * @return array<string, mixed>
     */
    private function comConferencia(array $dados, array $conferencia): array
    {
        if ($conferencia !== []) {
            $dados['conferencia'] = $conferencia;
        }

        return $dados;
    }

    public function registrarExclusao(Model $modelo): void
    {
        $this->registrar('excluiu', class_basename($modelo), $modelo->getKey(), anteriores: $this->retrato($modelo));
    }

    /** @return array<string, mixed> */
    public function retrato(Model $modelo): array
    {
        $dados = $modelo->attributesToArray();
        $nomes = $this->nomesDoMomento($dados);

        if ($nomes !== []) {
            $dados['_nomes'] = $nomes;
        }

        if ($modelo instanceof Lote) {
            $dados['materias_primas'] = $this->linhasDoLote($modelo);
        }

        if ($modelo instanceof Expedicao) {
            $dados['itens'] = $this->itensDaExpedicao($modelo);
        }

        return $dados;
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, string>
     */
    private function nomesDoMomento(array $dados): array
    {
        $nomes = [];

        foreach (CamposDaAuditoria::REFERENCIAS as $campo => [$modelo, $coluna]) {
            if (! isset($dados[$campo]) || ! is_numeric($dados[$campo])) {
                continue;
            }

            $nome = $modelo::query()->whereKey($dados[$campo])->value($coluna);

            if ($nome !== null) {
                $nomes[$campo] = $nome;
            }
        }

        return $nomes;
    }

    /** @return list<array<string, mixed>> */
    private function linhasDoLote(Lote $lote): array
    {
        return $lote->materiasPrimas()
            ->with(['recebimento:id,codigo', 'materiaPrima:id,nome,unidade_medida'])
            ->orderBy('recebimento_id')
            ->orderBy('id')
            ->get()
            ->map(fn (LoteMateriaPrima $linha) => [
                'recebimento_id' => $linha->recebimento_id,
                'recebimento' => $linha->recebimento?->codigo,
                'materia_prima_id' => $linha->materia_prima_id,
                'materia_prima' => $linha->materiaPrima?->nome,
                'quantidade_utilizada' => $linha->quantidade_utilizada,
                'unidade' => $linha->materiaPrima?->unidade_medida,
                'principal' => (bool) $linha->principal,
                'custo_unitario' => $linha->custo_unitario,
            ])
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function itensDaExpedicao(Expedicao $expedicao): array
    {
        return $expedicao->itens()
            ->with(['lote' => fn ($consulta) => $consulta->withTrashed()->select('id', 'codigo_lote', 'produto_id', 'unidade_medida'), 'lote.produto:id,nome'])
            ->orderBy('lote_id')
            ->orderBy('id')
            ->get()
            ->map(fn (ExpedicaoItem $item) => [
                'lote_id' => $item->lote_id,
                'lote' => $item->lote?->codigo_lote,
                'produto' => $item->lote?->produto?->nome,
                'quantidade' => $item->quantidade,
                'unidade' => $item->lote?->unidade_medida,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>|null  $anteriores
     * @param  array<string, mixed>|null  $novos
     */
    private function registrar(
        string $acao,
        string $entidade,
        int|string|null $entidadeId,
        ?array $anteriores = null,
        ?array $novos = null,
        ?User $usuario = null,
    ): void {
        $autor = $usuario ?? $this->request->user();

        AuditLog::create([
            'empresa_id' => $autor?->empresa_id ?? EmpresaAtual::id(),
            'user_id' => $autor?->id,
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'dados_anteriores' => $anteriores === null ? null : $this->ocultarSensiveis($anteriores),
            'dados_novos' => $novos === null ? null : $this->ocultarSensiveis($novos),
            'ip' => $this->request->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function ocultarSensiveis(array $dados): array
    {
        foreach (['password', 'remember_token'] as $campo) {
            unset($dados[$campo]);
        }

        return $dados;
    }
}
