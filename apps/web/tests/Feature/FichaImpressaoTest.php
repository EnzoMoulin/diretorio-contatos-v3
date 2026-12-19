<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Ficha A4 por unidade, fórum e Sede (fatia 3, passo 4 da #75; fórum e Sede
 * em 14/12). A ficha é peça própria: oculta na tela e impressa inteira, com
 * todos os setores abertos — inclusive os recolhidos e os sem canal. No fórum
 * e na Sede ela desce a árvore: contatos diretos, unidades e setores na ordem
 * do catálogo.
 *
 * @return array{forum: Local, unidade: No, setor: No, vazio: No}
 */
function ficha_fixture(): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Linhares',
        'codigo_ibge' => '3203205',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'chave' => 'FOR0710',
        'nome' => 'Fórum de Linhares',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
        'endereco' => 'Rua Exemplo, 101',
        'cep' => '29900-000',
        'ordem_num' => 1,
    ]);

    $unidade = No::factory()->create([
        'chave' => 'UNI0711',
        'local_id' => $forum->id,
        'nome' => 'Secretaria',
        'pai_id' => null,
        'ordem_num' => 2,
    ]);

    $setor = No::factory()->create([
        'chave' => 'UNI0712',
        'local_id' => $forum->id,
        'nome' => 'Balcão',
        'pai_id' => $unidade->id,
        'ordem_num' => 1,
    ]);

    // Setor sem canal: entra na ficha com o vazio declarado, não desaparece.
    $vazio = No::factory()->create([
        'chave' => 'UNI0713',
        'local_id' => $forum->id,
        'nome' => 'Arquivo',
        'pai_id' => $unidade->id,
        'ordem_num' => 2,
    ]);

    // Contato do próprio fórum: na ficha do fórum ele abre o bloco "Contatos
    // do fórum", antes das unidades.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0000', 'descricao' => 'Atendimento',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Balcão',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0002', 'descricao' => 'Geral',
    ]);

    // E-mail no bloco da unidade: valor comprido ganha a linha inteira.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'E-mail',
        'valor' => 'secretaria.linhares@exemplo.jus.br', 'descricao' => 'Atendimento',
    ]);

    return compact('forum', 'unidade', 'setor', 'vazio');
}

it('imprime a ficha da unidade inteira, com os setores abertos', function () {
    ['unidade' => $unidade] = ficha_fixture();

    $html = $this->get('/local/'.$unidade->chave)->assertOk()->getContent();
    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Unidade')
        // Cabeçalho de marca com a data, como nas folhas de /listas (19/12/2026).
        ->toContain('class="ficha-topo"')
        ->toContain('Contatos do Judiciário do Espírito Santo')
        ->toContain('aria-hidden="true"')
        // O contato da própria unidade e os dois do setor, mesmo recolhido.
        ->toContain('(27) 3333-0002')
        ->toContain('XXXX')
        // Setor homogêneo: o tipo sobe para o título e não se repete na linha.
        ->toContain('<em>Ramal</em>')
        ->not->toContain('Ramal · Balcão')
        // Setor sem canal também sai, com o vazio declarado.
        ->toContain('Arquivo')
        ->toContain('sem canal cadastrado')
        // Unidade pequena em uma coluna; e-mail em linha inteira.
        ->toContain('ficha-corpo--curta')
        ->toContain('ficha-linha--larga')
        // A nota de dados fictícios fecha toda folha.
        ->toContain('Demonstração — dados fictícios')
        ->toContain('impresso em');
});

it('imprime a ficha do fórum com os contatos e a árvore de unidades e setores', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('Imprimir/Salvar PDF de Fórum de Linhares')
        ->getContent();

    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Fórum')
        ->toContain('Contatos do fórum')
        ->toContain('(27) 3333-0000')
        ->toContain('Secretaria')
        ->toContain('Secretaria › Balcão')
        ->toContain('Secretaria › Arquivo')
        // O tipo do setor homogêneo sobe para o título; o vazio continua dito.
        ->toContain('<em>Ramal</em>')
        ->toContain('sem canal cadastrado')
        ->toContain('Contatos do Judiciário do Espírito Santo')
        ->not->toContain('Ficha A4 · Unidade');
});

it('imprime a ficha da Sede com as unidades e os contatos', function () {
    $sede = Local::factory()->sede()->create([
        'endereco' => 'Palácio Exemplo, 1',
        'cep' => '29000-000',
    ]);

    $presidencia = No::factory()->create([
        'chave' => 'UNI0001',
        'local_id' => $sede->id,
        'nome' => 'Presidência',
        'pai_id' => null,
        'ordem_num' => 1,
    ]);

    Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => null, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Protocolo',
    ]);

    Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => $presidencia->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Gabinete',
    ]);

    $html = $this->get('/local/MUN0000')
        ->assertOk()
        ->assertSee('Imprimir/Salvar PDF de Sede Administrativa')
        ->getContent();

    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Sede')
        ->toContain('Contatos da sede')
        ->toContain('Sede Administrativa')
        // A Sede fala "sede", nunca "estrutura central" — inclusive na ficha.
        ->not->toContain('estrutura central')
        ->toContain('unidades')
        ->toContain('Presidência')
        ->toContain('Gabinete')
        ->not->toContain('Ficha A4 · Fórum');
});
