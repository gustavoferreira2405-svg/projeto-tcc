<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;

class LeitorDeNfe
{
    private DOMXPath $xpath;

    /** @return array<string, mixed> */
    public function ler(string $conteudo): array
    {
        $this->xpath = new DOMXPath($this->carregar($conteudo));

        $nota = $this->elemento('//*[local-name()="infNFe"]');

        if (! $nota) {
            $this->recusar('O arquivo não é o XML de uma NF-e. Use o arquivo .xml que o fornecedor enviou, não o PDF da nota.');
        }

        $modelo = $this->texto('ide/mod', $nota);

        if ($modelo !== '' && $modelo !== '55') {
            $this->recusar("Este XML é de uma nota modelo {$modelo}. Só a NF-e, modelo 55, pode ser importada.");
        }

        $itens = $this->itens($nota);

        if ($itens === []) {
            $this->recusar('A nota não tem nenhum item de produto.');
        }

        $chave = preg_replace('/\D/', '', $nota->getAttribute('Id')) ?: $this->texto('//*[local-name()="chNFe"]');

        return [
            'chave' => strlen((string) $chave) === 44 ? $chave : null,
            'numero' => $this->texto('ide/nNF', $nota),
            'serie' => $this->texto('ide/serie', $nota),
            'data_emissao' => $this->data($this->texto('ide/dhEmi', $nota) ?: $this->texto('ide/dEmi', $nota)),
            'tipo_operacao' => $this->texto('ide/tpNF', $nota),
            'emitente' => $this->participante('emit', 'enderEmit', $nota),
            'destinatario' => $this->participante('dest', 'enderDest', $nota),
            'itens' => $itens,
        ];
    }

    private function carregar(string $conteudo): DOMDocument
    {
        if (stripos($conteudo, '<!DOCTYPE') !== false || stripos($conteudo, '<!ENTITY') !== false) {
            $this->recusar('O arquivo traz declarações que uma NF-e não tem. Use o XML original da nota.');
        }

        $documento = new DOMDocument;
        $errosAnteriores = libxml_use_internal_errors(true);
        $carregou = $documento->loadXML($conteudo, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($errosAnteriores);

        if (! $carregou) {
            $this->recusar('Não foi possível ler o arquivo. Confira se é o XML da nota, sem alterações.');
        }

        return $documento;
    }

    /** @return array<int, array<string, mixed>> */
    private function itens(DOMElement $nota): array
    {
        $itens = [];

        foreach ($this->xpath->query($this->caminho('det'), $nota) as $detalhe) {
            $produto = $this->elemento('prod', $detalhe);

            if (! $produto) {
                continue;
            }

            $base = [
                'item' => (int) $detalhe->getAttribute('nItem'),
                'codigo' => $this->texto('cProd', $produto),
                'descricao' => $this->texto('xProd', $produto),
                'unidade' => $this->texto('uCom', $produto),
                'quantidade' => (float) $this->texto('qCom', $produto),
                'valor_unitario' => (float) $this->texto('vUnCom', $produto),
                'valor_total' => (float) $this->texto('vProd', $produto),
                'lote' => null,
                'data_fabricacao' => null,
                'data_validade' => null,
            ];

            $rastros = $this->xpath->query($this->caminho('rastro'), $produto);

            if ($rastros->length === 0) {
                $itens[] = $base;

                continue;
            }

            foreach ($rastros as $rastro) {
                $quantidade = (float) $this->texto('qLote', $rastro) ?: $base['quantidade'];

                $itens[] = [
                    ...$base,
                    'quantidade' => $quantidade,
                    'valor_total' => round($quantidade * $base['valor_unitario'], 2),
                    'lote' => $this->texto('nLote', $rastro) ?: null,
                    'data_fabricacao' => $this->data($this->texto('dFab', $rastro)),
                    'data_validade' => $this->data($this->texto('dVal', $rastro)),
                ];
            }
        }

        return $itens;
    }

    /** @return array<string, string>|null */
    private function participante(string $grupo, string $endereco, DOMElement $nota): ?array
    {
        $elemento = $this->elemento($grupo, $nota);

        if (! $elemento) {
            return null;
        }

        return [
            'documento' => strtoupper($this->texto('CNPJ', $elemento) ?: $this->texto('CPF', $elemento)),
            'nome' => $this->texto('xNome', $elemento),
            'fantasia' => $this->texto('xFant', $elemento),
            'municipio' => $this->texto("{$endereco}/xMun", $elemento),
            'uf' => $this->texto("{$endereco}/UF", $elemento),
            'telefone' => $this->texto("{$endereco}/fone", $elemento),
        ];
    }

    private function caminho(string $caminho): string
    {
        if (str_starts_with($caminho, '//')) {
            return $caminho;
        }

        return implode('/', array_map(
            fn (string $parte) => "*[local-name()=\"{$parte}\"]",
            explode('/', $caminho),
        ));
    }

    private function elemento(string $caminho, ?DOMElement $contexto = null): ?DOMElement
    {
        $resultado = $this->xpath->query($this->caminho($caminho), $contexto)->item(0);

        return $resultado instanceof DOMElement ? $resultado : null;
    }

    private function texto(string $caminho, ?DOMElement $contexto = null): string
    {
        return trim($this->elemento($caminho, $contexto)?->textContent ?? '');
    }

    private function data(string $valor): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}/', $valor) ? substr($valor, 0, 10) : null;
    }

    private function recusar(string $mensagem): never
    {
        throw ValidationException::withMessages(['arquivo' => $mensagem]);
    }
}
