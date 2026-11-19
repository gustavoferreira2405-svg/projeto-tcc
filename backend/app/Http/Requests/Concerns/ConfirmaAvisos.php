<?php

namespace App\Http\Requests\Concerns;

trait ConfirmaAvisos
{
    /** @return array<string, list<string>> */
    protected function regrasDaConfirmacao(): array
    {
        return [
            'avisos_confirmados' => ['sometimes', 'array', 'max:10'],
            'avisos_confirmados.*' => ['string', 'max:40'],
        ];
    }

    /** @return array<string, mixed> */
    public function dadosDoRegistro(): array
    {
        return $this->safe()->except('avisos_confirmados');
    }

    /** @return list<string> */
    public function avisosConfirmados(): array
    {
        return array_values($this->validated('avisos_confirmados', []));
    }
}
