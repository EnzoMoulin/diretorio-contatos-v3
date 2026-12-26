<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Selo de procedência — a mesma regra para contato e telefone útil, e a idade
 * do dado na unidade (ideia 15 do backlog).
 *
 * O selo só afirma o que está declarado: precisa de fonte **e** data. O seed de
 * demonstração grava `seed_mascarado.json` em todos os contatos e nenhuma data;
 * publicar a fonte sozinha diria "atual" ao visitante, e é ruído, não
 * procedência. Fonte vazia ou data nula também não viram selo.
 *
 * A idade do dado (26/12/2026) aplica a mesma regra ao conjunto: só entra na
 * conta o contato com fonte e data. Sem nenhum, a unidade diz "Sem documento de
 * origem registrado"; com algum, a linha mostra o documento mais recente com o
 * rótulo do arquivo (`oficio-2024-03.pdf` → "ofício de março/2024") e a idade
 * em anos e meses.
 */
final class Procedencia
{
    /** Marcador do seed de demonstração na coluna `fonte` — não é procedência. */
    private const FONTE_DEMO = 'seed_mascarado.json';

    /** Fuso da idade — o mesmo da data impressa na ficha. */
    private const FUSO = 'America/Sao_Paulo';

    /** @var array<int, string> */
    private const MESES = [
        1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
        5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
        9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
    ];

    /** @return array{fonte: string, desde: string}|null */
    public static function vigencia(string $fonte, ?CarbonInterface $desde): ?array
    {
        $fonte = trim($fonte);

        if ($fonte === '' || $fonte === self::FONTE_DEMO || $desde === null) {
            return null;
        }

        return [
            'fonte' => $fonte,
            'desde' => $desde->format('m/Y'),
        ];
    }

    /**
     * Nome de leitura do arquivo de origem. Os dois formatos que o seed de
     * produção tem (`oficio-AAAA-MM.pdf` e `catalogo-sede-AAAA-MM-DD.pdf`)
     * viram frase; qualquer outro volta como está, porque inventar um nome
     * bonito para fonte desconhecida seria mentir.
     */
    public static function rotulo(string $fonte): string
    {
        $fonte = trim($fonte);

        if (preg_match('/^oficio-(\d{4})-(\d{2})/i', $fonte, $m) === 1 && isset(self::MESES[(int) $m[2]])) {
            return 'ofício de '.self::MESES[(int) $m[2]].'/'.$m[1];
        }

        if (preg_match('/^catalogo-sede-(\d{4})-(\d{2})/i', $fonte, $m) === 1 && isset(self::MESES[(int) $m[2]])) {
            return 'catálogo da Sede de '.self::MESES[(int) $m[2]].'/'.$m[1];
        }

        return $fonte;
    }

    /**
     * Idade em linguagem de conversa: "hoje", "há 12 dias", "há 3 meses",
     * "há 2 anos e 9 meses". Sem dias junto dos meses — a pergunta é "isto
     * está atual?", não o aniversário do ofício. Data futura é dita como é:
     * o dado está errado e a linha não pode fingir que é de hoje.
     */
    public static function idade(CarbonInterface $desde, ?CarbonInterface $hoje = null): string
    {
        $hoje = ($hoje ?? now(self::FUSO))->copy()->setTimezone(self::FUSO)->startOfDay();
        $dia = self::dia($desde->format('Y-m-d'));

        if ($dia === null) {
            return 'data desconhecida';
        }

        if ($dia->equalTo($hoje)) {
            return 'hoje';
        }

        if ($dia->greaterThan($hoje)) {
            return 'data futura';
        }

        $diferenca = $dia->diff($hoje);
        $anos = (int) $diferenca->y;
        $meses = (int) $diferenca->m;

        if ($anos === 0 && $meses === 0) {
            $dias = (int) $dia->diffInDays($hoje);

            return $dias === 1 ? 'há 1 dia' : 'há '.$dias.' dias';
        }

        $partes = [];

        if ($anos > 0) {
            $partes[] = $anos === 1 ? '1 ano' : $anos.' anos';
        }

        if ($meses > 0) {
            $partes[] = $meses === 1 ? '1 mês' : $meses.' meses';
        }

        return 'há '.implode(' e ', $partes);
    }

    /**
     * Resumo de procedência de um conjunto de contatos — a unidade, o local
     * inteiro ou o recorte de um canal na ficha.
     *
     * @param  iterable<array<string, mixed>>  $contatos  linhas com `fonte` e `vigente_desde` (data ISO ou null)
     * @return array{total: int, com_documento: int, mais_recente: array{fonte: string, rotulo: string, data: string, idade: string}|null, mais_antigo: array{fonte: string, rotulo: string, data: string, idade: string}|null}
     */
    public static function resumo(iterable $contatos, ?CarbonInterface $hoje = null): array
    {
        $hoje = ($hoje ?? now(self::FUSO))->copy()->setTimezone(self::FUSO)->startOfDay();

        $total = 0;
        $comDocumento = 0;
        $recente = null;
        $antigo = null;

        foreach ($contatos as $contato) {
            $total++;

            $fonte = trim((string) ($contato['fonte'] ?? ''));
            $dia = self::dia($contato['vigente_desde'] ?? null);

            if ($dia === null || self::vigencia($fonte, $dia) === null) {
                continue;
            }

            $comDocumento++;
            $iso = $dia->format('Y-m-d');

            if ($recente === null || $iso > $recente['iso']) {
                $recente = ['iso' => $iso, 'doc' => self::documento($fonte, $dia, $hoje)];
            }

            if ($antigo === null || $iso < $antigo['iso']) {
                $antigo = ['iso' => $iso, 'doc' => self::documento($fonte, $dia, $hoje)];
            }
        }

        return [
            'total' => $total,
            'com_documento' => $comDocumento,
            'mais_recente' => $recente['doc'] ?? null,
            'mais_antigo' => $antigo !== null && $antigo['iso'] !== $recente['iso'] ? $antigo['doc'] : null,
        ];
    }

    /**
     * A linha da ideia 15: "Mais recente: ofício de março/2024 · 01/03/2024 ·
     * há 2 anos e 9 meses". Sem documento nenhum no conjunto, a frase é a do
     * backlog, ao pé da letra; sem contato nenhum, não há linha.
     *
     * @param  array{total: int, com_documento: int, mais_recente: array{fonte: string, rotulo: string, data: string, idade: string}|null, mais_antigo: array{fonte: string, rotulo: string, data: string, idade: string}|null}  $resumo
     */
    public static function linha(array $resumo): ?string
    {
        if ($resumo['total'] === 0) {
            return null;
        }

        $recente = $resumo['mais_recente'];

        if ($resumo['com_documento'] === 0 || $recente === null) {
            return 'Sem documento de origem registrado';
        }

        $partes = ['Mais recente: '.$recente['rotulo'].' · '.$recente['data'].' · '.$recente['idade']];

        if ($resumo['mais_antigo'] !== null) {
            $partes[] = 'documentos desde '.$resumo['mais_antigo']['data'];
        }

        if ($resumo['com_documento'] < $resumo['total']) {
            $partes[] = $resumo['com_documento'].' de '.$resumo['total'].' contatos com documento';
        }

        return implode(' · ', $partes);
    }

    /**
     * Documento de origem pronto para a linha: rótulo, data brasileira e idade.
     *
     * @return array{fonte: string, rotulo: string, data: string, idade: string}
     */
    private static function documento(string $fonte, CarbonInterface $dia, CarbonInterface $hoje): array
    {
        return [
            'fonte' => $fonte,
            'rotulo' => self::rotulo($fonte),
            'data' => $dia->format('d/m/Y'),
            'idade' => self::idade($dia, $hoje),
        ];
    }

    /** Data ISO ou Carbon do cast como dia civil no fuso do app. */
    private static function dia(mixed $valor): ?CarbonImmutable
    {
        if ($valor instanceof \DateTimeInterface) {
            $texto = $valor->format('Y-m-d');
        } elseif (is_string($valor)) {
            $texto = substr(trim($valor), 0, 10);
        } else {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $texto, self::FUSO);
    }
}
