<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use Illuminate\Support\Carbon;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Ficha do contato — fatia 3, passo 2 da #75.
 *
 * A página é a folha da navegação: o dono mais específico (setor, unidade ou
 * fórum/Sede) é o título e recebe a estrela; a unidade do setor sobe para o fio
 * e o valor é o que se copia. O que estes testes provam é a regra — foco e
 * âncora do "voltar", ação por tipo, selo só quando declarado, 404 de nó
 * arquivado e o link da linha do local —, não os totais do seed, que continuam
 * medidos contra o banco cheio.
 *
 * @return array{comarca: Comarca, forum: Local, unidade: No, setor: No}
 */
function contato_fixture(): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Linhares',
        'codigo_ibge' => '3203205',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'nome' => 'Fórum de Linhares',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
        'endereco' => 'Rua Exemplo, 101',
        'cep' => '29900-000',
    ]);

    $unidade = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Secretaria', 'pai_id' => null, 'ordem_num' => 1,
    ]);

    $setor = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Protocolo', 'pai_id' => $unidade->id, 'ordem_num' => 1,
    ]);

    return compact('comarca', 'forum', 'unidade', 'setor');
}

it('abre a ficha do contato de setor com o setor no título, a unidade no fio e o voltar ancorado', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor] = contato_fixture();

    $contato = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id,
        'tipo' => 'Telefone', 'valor' => '(27) 3333-0001', 'descricao' => 'Balcão',
    ]);

    $this->get('/contato/'.$contato->chave)
        ->assertOk()
        // O título é o dono mais específico (o setor), não a unidade e não o
        // valor; o link do título leva à âncora dele na página da unidade.
        ->assertSee('id="painel-titulo"', false)
        ->assertSeeInOrder([
            'id="painel-titulo"',
            'href="'.route('local', $unidade->chave).'#'.$setor->chave.'"',
            '>Protocolo</a>',
        ], false)
        // O fio mostra comarca, fórum e a unidade acima do setor.
        ->assertSeeInOrder(['Linhares', 'Fórum de Linhares', 'Secretaria', 'Protocolo', 'Telefone · Balcão'], false)
        ->assertSee('href="'.route('local', $unidade->chave).'">Secretaria</a>', false)
        ->assertDontSee('class="contato-setor"', false)
        // A estrela guarda o setor (o dono do título), não a unidade.
        ->assertSee('data-favorito="'.$setor->chave.'"', false)
        ->assertDontSee('data-favorito="'.$unidade->chave.'"', false)
        ->assertSee('(27) 3333-0001')
        // O voltar vai para a unidade com a âncora do setor e diz o destino.
        ->assertSee('href="'.route('local', $unidade->chave).'#'.$setor->chave.'"', false)
        ->assertSee('aria-label="Voltar para unidade · Secretaria"', false)
        // A comarca tem um só fórum: o elo é texto, não link (14/12).
        ->assertSee('<span class="trilha-texto">Linhares</span>', false)
        ->assertDontSee('href="'.route('comarca', $forum->comarca->chave).'"', false)
        ->assertSee('href="'.route('local', $forum->chave).'"', false);
});

it('faz da comarca um link quando ela tem mais de um fórum', function () {
    ['comarca' => $comarca, 'forum' => $forum, 'setor' => $setor] = contato_fixture();

    // Segundo fórum ativo na mesma comarca: agora há escolha a fazer.
    Local::factory()->create(['comarca_id' => $comarca->id]);

    $contato = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id,
        'tipo' => 'Telefone', 'valor' => '(27) 3333-0002', 'descricao' => 'Protocolo',
    ]);

    $this->get('/contato/'.$contato->chave)
        ->assertOk()
        ->assertSee('href="'.route('comarca', $comarca->chave).'"', false)
        ->assertDontSee('<span class="trilha-texto">Linhares</span>', false);
});

it('abre o contato do próprio fórum com o voltar para o fórum, sem nível de unidade', function () {
    ['forum' => $forum] = contato_fixture();

    $contato = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null,
        'tipo' => 'E-mail', 'valor' => 'linhares@exemplo.jus.br', 'descricao' => 'Institucional',
    ]);

    $this->get('/contato/'.$contato->chave)
        ->assertOk()
        ->assertSee('Fórum de Linhares')
        ->assertSee('E-mail · Institucional')
        ->assertSee('href="'.route('local', $forum->chave).'"', false)
        ->assertSee('Voltar para fórum · Fórum de Linhares', false)
        // E-mail em mono menor e ação de abrir o cliente de correio.
        ->assertSee('contato-grande-email', false)
        ->assertSee('href="mailto:linhares@exemplo.jus.br"', false);
});

it('chama a Sede pelo nome e não oferece whatsapp com número mascarado', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $unidade = No::factory()->create(['local_id' => $sede->id, 'nome' => 'Presidência', 'pai_id' => null]);

    $mascarado = Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => $unidade->id,
        'tipo' => 'WhatsApp', 'valor' => '(27) 99888-XXXX', 'descricao' => '',
    ]);

    $this->get('/contato/'.$mascarado->chave)
        ->assertOk()
        ->assertSee('Voltar para unidade · Presidência', false)
        ->assertSee('Número mascarado na demonstração')
        ->assertDontSee('https://wa.me/', false);

    // Sem número completo não há ação: número mascarado não abre conversa.
    $completo = Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => null,
        'tipo' => 'WhatsApp', 'valor' => '(27) 99111-0001', 'descricao' => 'Geral',
    ]);

    $this->get('/contato/'.$completo->chave)
        ->assertOk()
        ->assertSee('https://wa.me/27991110001', false)
        ->assertSee('Voltar para sede · Sede Administrativa', false)
        ->assertDontSee('estrutura central');
});

it('no setor da Sede, o título é o setor e a Sede e a unidade vão para o fio', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $unidade = No::factory()->create(['local_id' => $sede->id, 'nome' => 'Presidência', 'pai_id' => null]);
    $setor = No::factory()->create(['local_id' => $sede->id, 'nome' => 'Chefia de Gabinete', 'pai_id' => $unidade->id]);

    $contato = Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => $setor->id,
        'tipo' => 'Ramal', 'valor' => '(27) 3333-0002', 'descricao' => 'Chefia de Gabinete',
    ]);

    $this->get('/contato/'.$contato->chave)
        ->assertOk()
        // Fio: Sede e unidade, na ordem da árvore, antes do título do setor.
        ->assertSeeInOrder([
            'href="'.route('local', $sede->chave).'">Sede Administrativa</a>',
            'href="'.route('local', $unidade->chave).'">Presidência</a>',
            'id="painel-titulo"',
            'href="'.route('local', $unidade->chave).'#'.$setor->chave.'">Chefia de Gabinete</a>',
        ], false)
        ->assertSee('href="'.route('local', $sede->chave).'"', false)
        // A estrela é do setor; o voltar segue para a unidade com a âncora.
        ->assertSee('data-favorito="'.$setor->chave.'"', false)
        ->assertDontSee('data-favorito="'.$unidade->chave.'"', false)
        ->assertDontSee('data-favorito="'.$sede->chave.'"', false)
        ->assertSee('href="'.route('local', $unidade->chave).'#'.$setor->chave.'"', false)
        ->assertSee('aria-label="Voltar para unidade · Presidência"', false)
        // Sem comarca, o fio não ganha o elo "Comarcas".
        ->assertDontSee('>Comarcas</a>', false);
});

it('mostra o selo de procedência só quando fonte e data estão declaradas', function () {
    ['forum' => $forum] = contato_fixture();

    $semData = Contato::factory()->create([
        'local_id' => $forum->id, 'fonte' => 'ramais-2026.pdf', 'vigente_desde' => null,
    ]);

    $this->get('/contato/'.$semData->chave)->assertOk()->assertDontSee('desde', false);

    // O seed de demonstração carrega o nome do arquivo em `fonte`: não é
    // procedência, é marcador — e não vira selo.
    $demo = Contato::factory()->create([
        'local_id' => $forum->id, 'fonte' => 'seed_mascarado.json', 'vigente_desde' => '2026-03-01',
    ]);

    $this->get('/contato/'.$demo->chave)->assertOk()->assertDontSee('seed_mascarado.json');

    $declarado = Contato::factory()->create([
        'local_id' => $forum->id, 'fonte' => 'ramais-2026.pdf', 'vigente_desde' => Carbon::parse('2026-03-01'),
    ]);

    $this->get('/contato/'.$declarado->chave)
        ->assertOk()
        ->assertSee('ramais-2026.pdf · desde 03/2026');
});

it('lista os outros contatos do mesmo dono, sem o próprio, na ordem do catálogo', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor] = contato_fixture();

    $proprio = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Ramal',
        'valor' => '(27) 3333-0004', 'descricao' => 'Balcão',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0009', 'descricao' => 'Geral', 'ordem_num' => 2, 'ordem_idx' => 1,
    ]);

    // Contato de outro dono (a unidade) não é irmão do contato do setor.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0099', 'descricao' => 'Secretaria',
    ]);

    $this->get('/contato/'.$proprio->chave)
        ->assertOk()
        ->assertSee('outros contatos do setor')
        ->assertSeeInOrder([
            'aria-expanded="true"',
            'aria-controls="irmaos-lista"',
            'outros contatos do setor',
            'id="irmaos-lista"',
        ], false)
        ->assertSee('<span class="secao-seta" aria-hidden="true">', false)
        ->assertSee('class="bloco-contatos bloco-recolhivel"', false)
        ->assertSee('(27) 3333-0009')
        ->assertDontSee('(27) 3333-0099');
});

it('diz de quem são os outros contatos: fórum, unidade ou setor', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor] = contato_fixture();

    $doForum = Contato::factory()->create(['local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Telefone']);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => null, 'tipo' => 'E-mail', 'valor' => 'forum@exemplo.jus.br']);

    $daUnidade = Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'Telefone']);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'E-mail', 'valor' => 'unidade@exemplo.jus.br']);

    $doSetor = Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Telefone']);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'E-mail', 'valor' => 'setor@exemplo.jus.br']);

    $this->get('/contato/'.$doForum->chave)->assertOk()->assertSee('outros contatos do fórum');
    $this->get('/contato/'.$daUnidade->chave)->assertOk()->assertSee('outros contatos da unidade');
    $this->get('/contato/'.$doSetor->chave)->assertOk()->assertSee('outros contatos do setor');

    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $daSede = Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null, 'tipo' => 'Telefone']);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null, 'tipo' => 'E-mail', 'valor' => 'sede@exemplo.jus.br']);

    $this->get('/contato/'.$daSede->chave)->assertOk()->assertSee('outros contatos da sede');
});

it('põe o endereço do dono no Google Maps e a comarca no rodapé da ficha', function () {
    ['forum' => $forum, 'comarca' => $comarca, 'setor' => $setor] = contato_fixture();

    $contato = Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $setor->id]);

    $this->get('/contato/'.$contato->chave)
        ->assertOk()
        ->assertSee('Rua Exemplo, 101')
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Rua+Exemplo%2C+101+29900-000', false)
        // Comarca de um só fórum não tem tela: o nome fica no rodapé, sem link.
        ->assertSee('class="local-comarca"', false)
        ->assertSee('comarca de')
        ->assertDontSee('href="'.route('comarca', $comarca->chave).'"', false)
        // O compartilhar leva a URL canônica da ficha, não a atual.
        ->assertSee('data-compartilhar', false)
        ->assertSee('data-url="'.route('contato', $contato->chave).'"', false);
});

it('responde 404 para contato inexistente, de local arquivado ou de nó arquivado', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor] = contato_fixture();

    $arquivado = Local::factory()->create(['arquivado_em' => now()]);
    $contatoDeLocalArquivado = Contato::factory()->create(['local_id' => $arquivado->id]);

    $noArquivado = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Antigo', 'arquivado_em' => now(),
    ]);
    $contatoDeNoArquivado = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $noArquivado->id,
    ]);

    $contatoDeSetorArquivado = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id,
    ]);
    $setor->update(['arquivado_em' => now()]);

    $this->get('/contato/C000000')->assertNotFound();
    $this->get('/contato/'.$contatoDeLocalArquivado->chave)->assertNotFound();
    $this->get('/contato/'.$contatoDeNoArquivado->chave)->assertNotFound();
    $this->get('/contato/'.$contatoDeSetorArquivado->chave)->assertNotFound();

    // O contato da unidade continua abrindo: só o nó arquivado perde a ficha.
    $vivo = Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $unidade->id]);
    $this->get('/contato/'.$vivo->chave)->assertOk();
});

it('não oferece discar para número mascarado', function () {
    ['forum' => $forum, 'setor' => $setor] = contato_fixture();

    $mascarado = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id,
        'tipo' => 'Ramal', 'valor' => 'XXXX', 'descricao' => 'Balcão',
    ]);

    $this->get('/contato/'.$mascarado->chave)
        ->assertOk()
        ->assertDontSee('href="tel:', false)
        ->assertDontSee('>ligar', false);
});

it('liga a linha de contato da página do local à ficha', function () {
    ['forum' => $forum, 'unidade' => $unidade] = contato_fixture();

    $contato = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id,
        'tipo' => 'Telefone', 'valor' => '(27) 3333-0001', 'descricao' => 'Geral',
    ]);

    $this->get('/local/'.$unidade->chave)
        ->assertOk()
        ->assertSee('href="'.route('contato', $contato->chave).'"', false)
        ->assertSee('linha-contato-alvo', false);
});
