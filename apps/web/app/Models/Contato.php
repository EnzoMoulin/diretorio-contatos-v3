<?php

namespace App\Models;

use App\Escopo\EscopoResolvido;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $chave
 * @property int $local_id
 * @property int|null $no_id
 * @property string $tipo
 * @property string $descricao
 * @property string $valor
 * @property string $fonte
 * @property \Illuminate\Support\Carbon|null $vigente_desde
 * @property \Illuminate\Support\Carbon|null $conferido_em
 * @property string $conferido_por
 */
class Contato extends Model
{
    /** @use HasFactory<\Database\Factories\ContatoFactory> */
    use HasFactory;

    /** Rótulos dos canais que o CHECK de `contatos.tipo` aceita. */
    public const TIPOS = [
        'Telefone' => 'Telefone',
        'WhatsApp' => 'WhatsApp',
        'Ramal' => 'Ramal',
        'E-mail' => 'E-mail',
        'Fax' => 'Fax',
    ];

    /** Canais que guardam número (o CHECK de `contatos.valor` os valida). */
    public const TIPOS_NUMERICOS = ['Telefone', 'WhatsApp', 'Ramal', 'Fax'];

    protected $table = 'contatos';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ordem_num' => 'float',
            'ordem_idx' => 'integer',
            'vigente_desde' => 'date',
            'conferido_em' => 'datetime',
            'criado_em' => 'datetime',
            'atualizado_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<Local, $this> */
    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }

    /** @return BelongsTo<No, $this> */
    public function no(): BelongsTo
    {
        return $this->belongsTo(No::class);
    }

    /**
     * Próxima chave sequencial no formato do v2 (`C000001`): o maior número
     * já usado + 1, mesmo que contatos antigos tenham sido removidos — a
     * chave nunca reaparece. Quem chama segura o advisory lock da chave
     * dentro da transação, para dois cadastros simultâneos não colidirem.
     */
    public static function proximaChave(): string
    {
        $linha = static::query()
            ->where('chave', '~', '^C[0-9]{6}$')
            ->selectRaw('coalesce(max(substring(chave from 2)::int), 0) as maior')
            ->first();

        return sprintf('C%06d', (int) ($linha?->getAttribute('maior') ?? 0) + 1);
    }

    /**
     * Ordem do catálogo do PJES, como o seed a grava: no seed o campo é `ordem`
     * (1…n em cada bloco), que a carga leva para `ordem_num`, acompanhado de
     * `ordem_idx` (a linha do catálogo) e da chave. O seed já põe o contato do
     * próprio fórum antes das unidades, agrupa cada rótulo no lugar em que a
     * página o imprime e numera `ordem` de 1…n por bloco; não há prioridade
     * artificial para "Geral". Uma regra só para a página do local, a ficha do
     * contato e os irmãos.
     *
     * @param  Builder<Contato>  $query
     */
    public function scopeNaOrdemDoCatalogo(Builder $query): void
    {
        $query->orderByRaw('ordem_num NULLS LAST')
            ->orderBy('ordem_idx')
            ->orderBy('chave');
    }

    /**
     * Contatos que o escopo pode editar. A Policy e a listagem usam a mesma
     * resolução — não há regra duplicada.
     *
     * @param  Builder<Contato>  $query
     * @return Builder<Contato>
     */
    public function scopeEditaveisPor(Builder $query, EscopoResolvido $escopo): Builder
    {
        $escopo->filtrarEditaveis($query);

        return $query;
    }

    /**
     * Contatos que o escopo pode ver (o demo vê tudo, inclusive sem escrever).
     *
     * @param  Builder<Contato>  $query
     * @return Builder<Contato>
     */
    public function scopeVisiveisPor(Builder $query, EscopoResolvido $escopo): Builder
    {
        $escopo->filtrarVisiveis($query);

        return $query;
    }
}
