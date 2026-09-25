<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmpresaRequest;
use App\Http\Resources\EmpresaResource;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;

class EmpresaController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function show(Request $request): EmpresaResource
    {
        $empresa = $request->user()->empresa;
        $this->authorize('view', $empresa);

        return EmpresaResource::make($empresa);
    }

    public function update(EmpresaRequest $request): EmpresaResource
    {
        $empresa = $request->user()->empresa;
        $anteriores = $empresa->getOriginal();

        $empresa->update($request->validated());
        $this->auditoria->registrarAtualizacao($empresa, $anteriores);

        return EmpresaResource::make($empresa->fresh());
    }
}
