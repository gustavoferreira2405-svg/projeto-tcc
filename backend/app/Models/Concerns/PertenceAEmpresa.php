<?php

namespace App\Models\Concerns;

use App\Models\Empresa;
use App\Models\Scopes\EmpresaScope;
use App\Support\EmpresaAtual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait PertenceAEmpresa
{
    public static function bootPertenceAEmpresa(): void
    {
        static::addGlobalScope(new EmpresaScope);

        static::creating(function (Model $modelo): void {
            if ($modelo->getAttribute('empresa_id') === null) {
                $modelo->setAttribute('empresa_id', EmpresaAtual::id() ?? $modelo->empresaHerdada());
            }
        });
    }

    public function empresaHerdada(): ?int
    {
        return null;
    }

    /** @param  class-string<Model>  $classe */
    protected function empresaDe(string $classe, mixed $id): ?int
    {
        if ($id === null) {
            return null;
        }

        return $classe::withoutGlobalScopes()->whereKey($id)->value('empresa_id');
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
