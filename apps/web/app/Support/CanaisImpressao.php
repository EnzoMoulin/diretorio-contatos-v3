<?php

namespace App\Support;

/**
 * Canais da ficha A4, na ordem do menu de impressão.
 *
 * O tipo é o que está gravado em `contatos.tipo`; o rótulo é o nome da opção e
 * do canal no papel. Os quatro são os mesmos da antiga folha de catálogo.
 * Desde 22/12/2026 a folha da comarca também aceita `?imprimir=<canal>`: o
 * mapa e a contagem moram aqui para o menu do local e o da comarca não
 * divergirem.
 */
final class CanaisImpressao
{
    /** @var array<string, array{tipo: string, icone: string, rotulo: string, plural: string, singular: string}> */
    public const CANAIS = [
        'telefones' => [
            'tipo' => 'Telefone', 'icone' => 'telefone', 'rotulo' => 'Telefones',
            'plural' => 'telefones', 'singular' => 'telefone',
        ],
        'whatsapp' => [
            'tipo' => 'WhatsApp', 'icone' => 'whatsapp', 'rotulo' => 'WhatsApp',
            'plural' => 'WhatsApp', 'singular' => 'WhatsApp',
        ],
        'emails' => [
            'tipo' => 'E-mail', 'icone' => 'email', 'rotulo' => 'E-mails',
            'plural' => 'e-mails', 'singular' => 'e-mail',
        ],
        'ramais' => [
            'tipo' => 'Ramal', 'icone' => 'ramais', 'rotulo' => 'Ramais',
            'plural' => 'ramais', 'singular' => 'ramal',
        ],
    ];

    /**
     * Canais com pelo menos um contato nos blocos dados, com o total de cada.
     *
     * @param  list<list<array{tipo: string}>>  $blocos
     * @return array<string, array{tipo: string, icone: string, rotulo: string, plural: string, singular: string, total: int}>
     */
    public static function comTotal(array $blocos): array
    {
        $canais = [];

        foreach (self::CANAIS as $slug => $canal) {
            $total = 0;

            foreach ($blocos as $contatos) {
                foreach ($contatos as $contato) {
                    if ($contato['tipo'] === $canal['tipo']) {
                        $total++;
                    }
                }
            }

            if ($total > 0) {
                $canais[$slug] = $canal + ['total' => $total];
            }
        }

        return $canais;
    }

    /**
     * `?imprimir=telefones` (ou `todos`) pede a ficha filtrada e abre a
     * impressão ao carregar; qualquer outro valor é ignorado e a página segue
     * inteira, sem imprimir sozinha.
     */
    public static function resolverPedido(mixed $pedido): ?string
    {
        if ($pedido === 'todos') {
            return 'todos';
        }

        return is_string($pedido) && isset(self::CANAIS[$pedido]) ? $pedido : null;
    }

    /**
     * O canal do recorte (`?imprimir=<canal>`), ou null na ficha inteira,
     * em `todos` e em pedido ignorado.
     *
     * @return array{tipo: string, icone: string, rotulo: string, plural: string, singular: string}|null
     */
    public static function canal(?string $impressao): ?array
    {
        return $impressao !== null && isset(self::CANAIS[$impressao])
            ? self::CANAIS[$impressao]
            : null;
    }
}
