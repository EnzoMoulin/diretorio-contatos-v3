<?php

namespace App\Support;

/**
 * A ficha do local como texto puro, para colar em WhatsApp, e-mail ou ofício
 * (item 16 do backlog, 22/12/2026).
 *
 * O texto segue a ordem e os títulos da ficha A4 — nome, meta, endereço,
 * e-mail do local e blocos por unidade/setor —, mas sem marcação, sem
 * cabeçalho de papel e sem os blocos vazios ("sem canal cadastrado" não é
 * informação útil fora da tela). Cada contato vira uma linha "Tipo: valor ·
 * descrição", omitindo a descrição quando ela repete o nome do bloco (o
 * "Balcão" do ramal logo abaixo do título "Balcão"). A montagem mora aqui,
 * fora do Blade, para poder ser testada e reaproveitada sem passar pela view.
 */
final class TextoDoLocal
{
    /**
     * @param  array{
     *     tipo: 'local'|'unidade',
     *     nome: string,
     *     rotulo: string,
     *     comarca: array{chave: string, nome: string, ibge: string|null, foruns: int}|null,
     *     forum: array{chave: string, nome: string}|null,
     *     endereco: string,
     *     cep: string,
     *     email: string,
     *     contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>,
     *     setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>,
     *     ficha: list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>
     * }  $local
     */
    public static function montar(array $local): string
    {
        $meta = $local['forum']
            ? $local['rotulo'].' · '.$local['forum']['nome']
            : ($local['comarca'] ? $local['rotulo'].' · '.$local['comarca']['nome'] : 'sede');

        $cabecalho = [$local['nome'], $meta];

        if (trim($local['endereco']) !== '') {
            $cabecalho[] = trim($local['endereco'])
                .(trim($local['cep']) !== '' ? ' · CEP '.trim($local['cep']) : '');
        }

        if (trim($local['email']) !== '') {
            $cabecalho[] = 'E-mail: '.trim($local['email']);
        }

        $partes = [implode("\n", $cabecalho)];

        foreach (self::blocos($local) as $bloco) {
            $linhas = self::linhasDeContatos($bloco['contatos'], $bloco['titulo']);

            if ($linhas !== []) {
                $partes[] = $bloco['titulo']."\n".implode("\n", $linhas);
            }
        }

        return implode("\n\n", $partes);
    }

    /**
     * @return list<array{titulo: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>
     */
    private static function blocos(array $local): array
    {
        $blocos = [];

        if ($local['tipo'] === 'unidade') {
            if ($local['contatos'] !== []) {
                $blocos[] = ['titulo' => 'Contatos da unidade', 'contatos' => $local['contatos']];
            }

            foreach ($local['setores'] as $setor) {
                if ($setor['contatos'] !== []) {
                    $blocos[] = ['titulo' => $setor['nome'], 'contatos' => $setor['contatos']];
                }
            }

            return $blocos;
        }

        foreach ($local['ficha'] as $bloco) {
            if ($bloco['contatos'] !== []) {
                $blocos[] = ['titulo' => $bloco['titulo'], 'contatos' => $bloco['contatos']];
            }
        }

        return $blocos;
    }

    /**
     * @param  list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>  $contatos
     * @return list<string>
     */
    private static function linhasDeContatos(array $contatos, string $titulo): array
    {
        $linhas = [];
        $semTrilha = preg_replace('/^.* › /u', '', $titulo);
        $ultimo = trim($semTrilha ?? $titulo);

        foreach ($contatos as $contato) {
            $tipo = trim($contato['tipo']);
            $valor = trim($contato['valor']);
            $descricao = trim($contato['descricao']);

            $linha = $tipo !== '' ? $tipo.': '.$valor : $valor;

            if ($descricao !== '' && mb_strtolower($descricao) !== mb_strtolower($ultimo)) {
                $linha .= ' · '.$descricao;
            }

            $linhas[] = $linha;
        }

        return $linhas;
    }
}
