<?php

namespace App\Models;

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
     * `usr_00042:<papel>` em minúsculas. O regex não aceita `_`, então
     * GESTOR_COMARCA vira `gestor` — o papel cabe em uma palavra.
     */
    public static function autorDe(Usuario $usuario): string
    {
        $papel = match ($usuario->papel) {
            'ADMIN' => 'admin',
            'GESTOR_COMARCA' => 'gestor',
            'EDITOR' => 'editor',
            'DEMO' => 'demo',
            default => 'usuario',
        };

        return sprintf('usr_%05d:%s', $usuario->id, $papel);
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
