<?php

namespace App\Actions;

use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Support\Procedencia;

/**
 * Ficha do contato — fatia 3, passo 2 da #75.
 *
 * A página de contato é a última da navegação: o setor não tem tela (§5.9) e o
 * contato também não é um nível — é uma folha. Por isso o que manda no topo é
 * **quem é o dono**: a unidade (quando o contato está num setor), a unidade ou o
 * fórum (contato do próprio local), e a estrutura central, que na v3 é o local
 * `MUN0000`, não uma comarca.
 *
 * Decisões que valem registro:
 *
 *   - **O destino do "voltar" segue o dono, não o histórico.** Link comum, nunca
 *     `history.back()`: link direto, favorito e busca chegam sem histórico, e o
 *     destino tem de existir de qualquer jeito. Contato de setor volta para a
 *     unidade **com a âncora do setor** — o pai pode mudar sem a chave do setor
 *     mudar (mesma regra do 302 da página do local).
 *   - **Contato de nó arquivado não tem ficha.** Se o setor sumiu da navegação,
 *     a ficha dele vira 404; contato cuja unidade foi arquivada também. Chave
 *     órfã não vira tela, como na página do local.
 *   - **Endereço é o do dono, com o fallback do nó para o local.** 18 dos 856 nós
 *     têm endereço próprio; setor herda o da unidade, unidade herda o do fórum.
 *   - **O selo de procedência só sai quando está declarado.** O seed do demo tem
 *     `fonte = seed_mascarado.json` em todos os 1.807 contatos e nenhum
 *     `vigente_desde` — publicar isso seria ruído, não procedência. O selo
 *     (`fonte · desde mês/ano`, F-2) aparece quando o export do D-3 trouxer os
 *     dois campos de verdade.
 *   - **Irmãos são os contatos do mesmo dono**, até seis, na ordem do catálogo:
 *     é o caminho para o "Geral" que está sempre ao lado do Gabinete sem pedir
 *     outra busca.
 */
final class ObterContato
{
    /**
     * @return array{
     *     chave: string,
     *     tipo: string,
     *     descricao: string,
     *     valor: string,
     *     mascarado: bool,
     *     vigencia: array{fonte: string, desde: string}|null,
     *     dono: array{chave: string, nome: string, rotuloVoltar: string, url: string},
     *     setor: array{chave: string, nome: string, url: string}|null,
     *     trilha: array{comarca: array{chave: string, nome: string, foruns: int}|null, forum: array{chave: string, nome: string}|null},
     *     endereco: string,
     *     cep: string,
     *     comarca: array{chave: string, nome: string, ibge: string|null, foruns: int}|null,
     *     irmaos: list<array{chave: string, tipo: string, valor: string, descricao: string}>
     * }|null
     */
    public function executar(string $chave): ?array
    {
        $chave = strtoupper(trim($chave));

        $contato = Contato::query()
            ->with([
                'local.comarca:id,chave,nome,codigo_ibge',
                'no.pai:id,chave,nome,endereco,cep,arquivado_em',
            ])
            ->where('chave', $chave)
            ->first();

        if ($contato === null) {
            return null;
        }

        $local = $contato->local;

        // Local arquivado não tem página, e o contato dele é dado sem destino.
        if ($local === null || $local->arquivado_em !== null) {
            return null;
        }

        $no = $contato->no;

        if ($no !== null && $no->arquivado_em !== null) {
            return null;
        }

        $pai = $no?->pai;

        if ($no !== null && $no->pai_id !== null && $pai === null) {
            return null;
        }

        if ($pai !== null && $pai->arquivado_em !== null) {
            return null;
        }

        $dono = $this->dono($local, $no, $pai);
        [$endereco, $cep] = $this->lugar($local, $no, $pai);

        $foruns = $local->comarca === null ? 0 : Local::query()
            ->where('comarca_id', $local->comarca_id)
            ->where('tipo', 'FORUM')
            ->whereNull('arquivado_em')
            ->count();

        return [
            'chave' => $contato->chave,
            'tipo' => $contato->tipo,
            'descricao' => (string) $contato->descricao,
            'valor' => (string) $contato->valor,
            // O valor mascarado da demonstração nunca vira ação: o X não é número.
            'mascarado' => str_contains((string) $contato->valor, 'X'),
            'vigencia' => $this->vigencia($contato),
            'dono' => $dono,
            // O setor onde o contato mora (quando o dono é a unidade): o título
            // diz a unidade, esta linha diz o setor, e o link é a âncora dele.
            'setor' => $no !== null && $pai !== null ? [
                'chave' => $no->chave,
                'nome' => $no->nome,
                'url' => $dono['url'],
            ] : null,
            'trilha' => [
                'comarca' => $local->comarca === null ? null : [
                    'chave' => $local->comarca->chave,
                    'nome' => $local->comarca->nome,
                    'foruns' => $foruns,
                ],
                // A trilha só mostra o fórum quando o dono está abaixo dele.
                'forum' => $dono['chave'] === $local->chave ? null : [
                    'chave' => $local->chave,
                    'nome' => $local->nome,
                ],
            ],
            'endereco' => $endereco,
            'cep' => $cep,
            'comarca' => $local->comarca === null ? null : [
                'chave' => $local->comarca->chave,
                'nome' => $local->comarca->nome,
                'ibge' => $local->comarca->codigo_ibge,
                'foruns' => $foruns,
            ],
            'irmaos' => $this->irmaos($contato),
        ];
    }

    /**
     * Quem responde pelo contato: o local (contato sem nó), a unidade (contato
     * do nó) ou a unidade do setor (contato de setor) — com o rótulo do "voltar"
     * e o destino já resolvidos.
     *
     * @return array{chave: string, nome: string, rotuloVoltar: string, url: string}
     */
    private function dono(Local $local, ?No $no, ?No $pai): array
    {
        if ($no === null) {
            return [
                'chave' => $local->chave,
                'nome' => $local->nome,
                'rotuloVoltar' => $local->tipo === 'SEDE' ? 'estrutura central' : 'fórum',
                'url' => route('local', $local->chave),
            ];
        }

        if ($pai !== null) {
            return [
                'chave' => $pai->chave,
                'nome' => $pai->nome,
                'rotuloVoltar' => 'unidade',
                'url' => route('local', $pai->chave).'#'.$no->chave,
            ];
        }

        return [
            'chave' => $no->chave,
            'nome' => $no->nome,
            'rotuloVoltar' => 'unidade',
            'url' => route('local', $no->chave),
        ];
    }

    /**
     * Endereço e CEP do dono, com o fallback do nó para o local: setor usa o da
     * unidade, unidade sem endereço usa o do fórum. O par sai do mesmo nó — CEP
     * de um endereço com rua de outro não existe.
     *
     * @return array{0: string, 1: string}
     */
    private function lugar(Local $local, ?No $no, ?No $pai): array
    {
        foreach ([$no, $pai] as $candidato) {
            if ($candidato === null || trim((string) $candidato->endereco) === '') {
                continue;
            }

            return [trim((string) $candidato->endereco), trim((string) $candidato->cep)];
        }

        return [trim((string) $local->endereco), trim((string) $local->cep)];
    }

    /**
     * O selo (`fonte · desde mês/ano`) só existe com documento **e** data: sem
     * a data, a fonte sozinha diria "atual" ao visitante. A regra vale igual
     * para o telefone útil — mora em `App\Support\Procedencia`.
     *
     * @return array{fonte: string, desde: string}|null
     */
    private function vigencia(Contato $contato): ?array
    {
        return Procedencia::vigencia((string) $contato->fonte, $contato->vigente_desde);
    }

    /**
     * Contatos do mesmo dono, na ordem do catálogo, sem o próprio.
     *
     * @return list<array{chave: string, tipo: string, valor: string, descricao: string}>
     */
    private function irmaos(Contato $contato): array
    {
        return Contato::query()
            ->where('local_id', $contato->local_id)
            ->when(
                $contato->no_id === null,
                fn ($q) => $q->whereNull('no_id'),
                fn ($q) => $q->where('no_id', $contato->no_id),
            )
            ->whereKeyNot($contato->getKey())
            ->naOrdemDoCatalogo()
            ->limit(6)
            ->get(['chave', 'tipo', 'valor', 'descricao'])
            ->map(fn (Contato $irmao): array => [
                'chave' => $irmao->chave,
                'tipo' => $irmao->tipo,
                'valor' => $irmao->valor,
                'descricao' => (string) $irmao->descricao,
            ])
            ->all();
    }
}
