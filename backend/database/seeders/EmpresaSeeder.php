<?php

namespace Database\Seeders;

use App\Enums\OrgaoDeRegistro;
use App\Models\Empresa;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    public const CNPJ = '11222333000181';

    public function run(): void
    {
        Empresa::updateOrCreate(['cnpj' => self::CNPJ], [
            'razao_social' => 'Polpa do Vale Agroindústria Ltda',
            'nome_fantasia' => 'Polpa do Vale',
            'inscricao_estadual' => '194602849',
            'registro_orgao' => OrgaoDeRegistro::Mapa,
            'registro_numero' => 'PI-001234',
            'cep' => '64120000',
            'logradouro' => 'Rodovia PI-112',
            'numero' => 'km 8',
            'bairro' => 'Zona Rural',
            'municipio' => 'União',
            'uf' => 'PI',
            'telefone' => '(86) 3242-1100',
            'email' => 'contato@polpadovale.com.br',
        ]);
    }

    public static function empresa(): Empresa
    {
        return Empresa::where('cnpj', self::CNPJ)->firstOrFail();
    }
}
