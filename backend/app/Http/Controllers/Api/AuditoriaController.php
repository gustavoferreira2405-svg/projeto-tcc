<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Support\EmpresaAtual;
use App\Support\NomesDaAuditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditoriaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('ver-auditoria');

        $filtros = $request->validate([
            'user_id' => ['nullable', 'integer', EmpresaAtual::existe('users')],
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

        $request->attributes->set(NomesDaAuditoria::class, NomesDaAuditoria::para($registros->getCollection()));

        return AuditLogResource::collection($registros)->additional([
            'opcoes' => [

                'acoes' => AuditLog::query()->distinct()->orderBy('acao')->pluck('acao'),
                'entidades' => AuditLog::query()->distinct()->orderBy('entidade')->pluck('entidade'),
            ],
        ]);
    }
}
