<?php

namespace App\Models\Scopes;

use App\Support\EmpresaAtual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class EmpresaScope implements Scope
{
    /** @param  Builder<Model>  $builder */
    public function apply(Builder $builder, Model $model): void
    {
        if (! EmpresaAtual::definida()) {
            return;
        }

        $empresaId = EmpresaAtual::id();

        if ($empresaId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('empresa_id'), $empresaId);
    }
}
