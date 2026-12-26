<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $chave
 * @property string $nome
 * @property string $tipo
 * @property string $valor
 * @property int $ordem_idx
 * @property string $fonte
 * @property \Illuminate\Support\Carbon|null $vigente_desde
 */
class TelefoneUtil extends Model
{
    /** @use HasFactory<\Database\Factories\TelefoneUtilFactory> */
    use HasFactory;

    /**
     * Cada subtítulo de Úteis (`nome`) é um local — o serviço — com um ou
     * mais números. O favorito é desse lugar, nunca do número: a chave é
     * derivada do nome, como `UTEIS-ESCOLA-DE-FORMACAO`, e não muda quando
     * o valor de um telefone muda (15/12/2026).
     */
    public const PREFIXO_GRUPO = 'UTEIS-';

    /**
     * Tipos que o formulário do painel oferece — os mesmos dois do admin do
     * v2. O `tipo` da tabela é texto livre no schema (`telefones_uteis` não
     * tem CHECK de tipo), mas o catálogo do seed só usa `Telefone` e o
     * formulário fecha para não inventar canal fora desta lista.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        'Telefone' => 'Telefone',
        'WhatsApp' => 'WhatsApp',
    ];

    public static function chaveDoGrupo(string $nome): string
    {
        return self::PREFIXO_GRUPO.Str::upper(Str::slug($nome, '-'));
    }

    /**
     * Próxima chave sequencial no formato do v2 (`UTL0001`): o maior número
     * já usado + 1, independente de telefones removidos. Quem chama segura o
     * advisory lock da chave dentro da transação.
     */
    public static function proximaChave(): string
    {
        $linha = static::query()
            ->where('chave', '~', '^UTL[0-9]{4}$')
            ->selectRaw('coalesce(max(substring(chave from 4)::int), 0) as maior')
            ->first();

        return sprintf('UTL%04d', (int) ($linha?->getAttribute('maior') ?? 0) + 1);
    }

    protected $table = 'telefones_uteis';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ordem_idx' => 'integer',
            'vigente_desde' => 'date',
            'criado_em' => 'datetime',
            'atualizado_em' => 'datetime',
        ];
    }
}
