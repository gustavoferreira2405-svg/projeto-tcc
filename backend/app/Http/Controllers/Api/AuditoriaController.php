<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Consulta do registro de auditoria (RNF de seguranca).
 *
 * Somente leitura, e so para o administrador. A tabela e append-only: a
 * aplicacao nunca atualiza nem apaga linhas, senao o registro deixaria de
 * servir como prova do que aconteceu.
 */
class AuditoriaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $filtros = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'acao' => ['nullable', 'string', 'max:20'],
            'entidade' => ['nullable', 'string', 'max:60'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
        ]);

        $registros = AuditLog::query()
            ->with('usuario')
            ->when(filled($filtros['user_id'] ?? null), fn ($q) => $q->where('user_id', $filtros['user_id']))
            ->when(filled($filtros['acao'] ?? null), fn ($q) => $q->where('acao', $filtros['acao']))
            ->when(filled($filtros['entidade'] ?? null), fn ($q) => $q->where('entidade', $filtros['entidade']))
            ->when(filled($filtros['data_inicio'] ?? null), fn ($q) => $q->whereDate('created_at', '>=', $filtros['data_inicio']))
            ->when(filled($filtros['data_fim'] ?? null), fn ($q) => $q->whereDate('created_at', '<=', $filtros['data_fim']))
            ->orderByDesc('id')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return AuditLogResource::collection($registros)->additional([
            'opcoes' => [
                // Vem do proprio banco: a lista acompanha o que o sistema
                // realmente registrou, sem uma constante para manter em dia.
                'acoes' => AuditLog::query()->distinct()->orderBy('acao')->pluck('acao'),
                'entidades' => AuditLog::query()->distinct()->orderBy('entidade')->pluck('entidade'),
            ],
        ]);
    }
}
