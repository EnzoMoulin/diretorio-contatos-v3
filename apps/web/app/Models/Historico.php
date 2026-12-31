<?php

namespace App\Models;

use App\Support\AutoresDoHistorico;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Histórico do dado (tabela `historico`, expurgo de 180 dias), o contraponto da
 * `auditoria`, que guarda as tabelas do app. `antes`/`depois` são retratos
 * JSONB e `autor` é opaco (`usr_00042:admin`), como o CHECK do schema cobra.
 *
 * @property int $id
 * @property string $acao
 * @property string $entidade
 * @property string $entidade_chave
 * @property array<string, mixed>|null $antes
 * @property array<string, mixed>|null $depois
 * @property string $autor
 * @property string $request_id
 * @property \Illuminate\Support\Carbon $criado_em
 */
class Historico extends Model
{
    /** Chave interna e carimbos de tempo não são conteúdo do dado e ficam fora do retrato. */
    public const CAMPOS_FORA_DO_RETRATO = ['id', 'criado_em', 'atualizado_em'];

    /** Rótulos legíveis das entidades que a trilha registra (`entidade` → rótulo). */
    public const ENTIDADES = [
        'contato' => 'Contato',
        'no' => 'Unidade',
        'local' => 'Local',
        'comarca' => 'Comarca',
        'util' => 'Útil',
    ];

    /** Rótulos legíveis das ações da trilha (`acao` → rótulo). */
    public const ACOES = [
        'criar' => 'Criar',
        'atualizar' => 'Atualizar',
        'conferir' => 'Conferir',
        'remover' => 'Remover',
        'arquivar' => 'Arquivar',
        'restaurar' => 'Restaurar',
        'importar' => 'Importar',
        'expurgar' => 'Expurgar',
    ];

    protected $table = 'historico';

    public $timestamps = false;

    protected $fillable = [
        'acao',
        'entidade',
        'entidade_chave',
        'antes',
        'depois',
        'autor',
        'request_id',
    ];

    protected function casts(): array
    {
        return [
            'antes' => 'array',
            'depois' => 'array',
            'criado_em' => 'datetime',
        ];
    }

    /**
     * Identidade opaca no formato que o CHECK do schema aceita:
     * `usr_00042:<papel>` em minúsculas. O histórico antigo pode trazer `gestor`
     * (papel `GESTOR_COMARCA`, extinto em 29/12/2026 pelo ADR-012) gravado; a
     * leitura mostra o sufixo como está.
     */
    public static function autorDe(Usuario $usuario): string
    {
        $papel = match ($usuario->papel) {
            'ADMIN' => 'admin',
            'EDITOR' => 'editor',
            'DEMO' => 'demo',
            default => 'usuario',
        };

        return sprintf('usr_%05d:%s', $usuario->id, $papel);
    }

    /**
     * Retrato legível dos atributos do model para `antes`/`depois`: datas
     * viram `Y-m-d` e o resto sai como o cast entrega (bool, int, float,
     * string). O mesmo retrato serve à edição (só os campos que mudaram), à
     * criação (`depois` inteiro) e à remoção (`antes` inteiro).
     *
     * @return array<string, mixed>
     */
    public static function retrato(Model $model): array
    {
        $retrato = [];

        foreach (array_keys($model->getAttributes()) as $campo) {
            if (in_array($campo, self::CAMPOS_FORA_DO_RETRATO, true)) {
                continue;
            }

            $valor = $model->getAttribute($campo);

            $retrato[$campo] = $valor instanceof DateTimeInterface
                ? $valor->format('Y-m-d')
                : $valor;
        }

        return $retrato;
    }

    /**
     * A mudança registrada em uma linha legível: um `campo: antes → depois`
     * por campo do retrato (ou só `campo: valor` quando não mudou). É o mesmo
     * texto na aba Histórico e no widget "Últimas mudanças" do painel.
     */
    public function mudancaComoTexto(): string
    {
        $antes = $this->antes ?? [];
        $depois = $this->depois ?? [];
        $campos = array_unique([...array_keys($antes), ...array_keys($depois)]);

        $partes = [];

        foreach ($campos as $campo) {
            $de = self::valorLegivel($antes[$campo] ?? null);
            $para = self::valorLegivel($depois[$campo] ?? null);

            $partes[] = $de === $para ? "{$campo}: {$para}" : "{$campo}: {$de} → {$para}";
        }

        return implode(' · ', $partes);
    }

    /**
     * Nome legível do autor opaco (`usr_00042:admin` → "Enzo Moulin (admin)").
     * O que não casa com o formato do schema sai como veio.
     */
    public static function autorLegivel(string $autor): string
    {
        if ($autor === '') {
            return '—';
        }

        if (! preg_match('/^usr_(\d+):([a-z]+)$/', $autor, $partes)) {
            return $autor;
        }

        $nome = app(AutoresDoHistorico::class)->nome((int) $partes[1]);

        return $nome === null ? $autor : sprintf('%s (%s)', $nome, $partes[2]);
    }

    private static function valorLegivel(mixed $valor): string
    {
        return match (true) {
            $valor === null => '(vazio)',
            is_bool($valor) => $valor ? 'sim' : 'não',
            is_array($valor) => (string) json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $valor,
        };
    }

    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $depois
     */
    public static function registrar(
        Usuario $autor,
        string $acao,
        string $entidade,
        string $chave = '',
        ?array $antes = null,
        ?array $depois = null,
    ): self {
        return self::create([
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_chave' => $chave,
            'antes' => $antes,
            'depois' => $depois,
            'autor' => self::autorDe($autor),
            'request_id' => (string) request()->header('X-Request-ID', ''),
        ]);
    }
}
