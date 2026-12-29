<?php

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $nome
 * @property string $email
 * @property string $senha
 * @property string $papel
 * @property bool $ativo
 */
class Usuario extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory;

    use Notifiable;

    public const PAPEIS = ['ADMIN', 'GESTOR_COMARCA', 'EDITOR', 'DEMO'];

    /** Rótulo de cada papel no painel, na ordem em que o seletor os oferece. */
    public const PAPEIS_ROTULOS = [
        'ADMIN' => 'Administrador',
        'GESTOR_COMARCA' => 'Gestor de comarca',
        'EDITOR' => 'Editor',
        'DEMO' => 'Demonstração',
    ];

    /** O que cada papel faz no `/admin` — texto de apoio do seletor de papel. */
    public const PAPEIS_DESCRICAO = [
        'ADMIN' => 'Acesso total: o diretório inteiro, pedidos, usuários e papéis.',
        'GESTOR_COMARCA' => 'Edita o diretório dentro das comarcas concedidas.',
        'EDITOR' => 'Edita o diretório dentro dos locais e unidades concedidos.',
        'DEMO' => 'Lê o painel inteiro; não escreve.',
    ];

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'usuarios';

    /**
     * `papel` e `ativo` ficam fora do fillable de propósito: só Actions
     * (`CriarUsuario`, `AlterarPapel`, `DefinirAtivo`) os alteram, para que
     * nenhum request consiga escalar privilégio por mass assignment. A senha
     * também só muda por Action (`DefinirSenha`, `CriarUsuario`).
     */
    protected $fillable = [
        'nome',
        'email',
        'senha',
    ];

    protected $hidden = [
        'senha',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'senha' => 'hashed',
            'ativo' => 'boolean',
            'email_verificado_em' => 'datetime',
            'criado_em' => 'datetime',
            'atualizado_em' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->senha;
    }

    public function getAuthPasswordName(): string
    {
        return 'senha';
    }

    /**
     * Só usuário ativo entra no painel `/admin`. O papel decide o que pode
     * fazer lá dentro (Policy + escopo): `DEMO` entra e só lê.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->ativo && in_array($this->papel, self::PAPEIS, true);
    }

    /**
     * Nome exibido no topo do painel: o usuário não tem coluna `name`.
     */
    public function getFilamentName(): string
    {
        return $this->nome;
    }

    public function ehAdmin(): bool
    {
        return $this->papel === 'ADMIN';
    }

    public function ehDemo(): bool
    {
        return $this->papel === 'DEMO';
    }

    /** @return HasMany<Acesso, $this> */
    public function acessos(): HasMany
    {
        return $this->hasMany(Acesso::class);
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }
}
