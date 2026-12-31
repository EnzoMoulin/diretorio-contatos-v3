<?php

namespace App\Support;

use App\Models\Usuario;

/**
 * Nome legível do autor opaco do histórico (`usr_00042:admin`). Carrega a
 * tabela de usuários uma única vez por requisição (o container `scoped` limpa
 * entre requests) e responde em memória: a página de Histórico e o widget de
 * últimas mudanças deixam de fazer uma consulta por linha.
 */
final class AutoresDoHistorico
{
    /** @var array<int, string>|null */
    private ?array $nomes = null;

    public function nome(int $id): ?string
    {
        if ($this->nomes === null) {
            /** @var array<int, string> $nomes */
            $nomes = Usuario::query()->pluck('nome', 'id')->all();
            $this->nomes = $nomes;
        }

        return $this->nomes[$id] ?? null;
    }
}
