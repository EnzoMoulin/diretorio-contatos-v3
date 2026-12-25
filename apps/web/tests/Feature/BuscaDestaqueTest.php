<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

/**
 * Item 2 da #97 — o mapa da busca acende as comarcas do resultado.
 *
 * O contrato é o `#malha-dados`, não a cor: `destaques` é a lista de IBGE que o
 * JS cruza com a malha, e a Sede sai como booleano porque é local (`MUN0000`),
 * sem polígono. O recorte da fixture cobre os quatro tipos que têm lugar no
 * mapa — comarca, local, nó e contato — e deixa uma comarca de fora para provar
 * que só o resultado acende.
 */
function destaque_fixture(): void
{
    // `endereco` fixo: o `streetAddress()` do Faker podia sortear "Vitória" e
    // o local de Serra casava com `q=vitoria` pelo endereço (a busca lê
    // nome + endereço + CEP desde 22/12), acendendo 3205002 sem ele estar no
    // resultado. Endereço neutro mantém o recorte nas chaves que o teste mede.
    $endereco = 'Rua A, 1';

    $vitoria = Comarca::factory()->create(['nome' => 'Vitória', 'codigo_ibge' => '3205309']);
    $forumVitoria = Local::factory()->create(['nome' => 'Fórum Cível', 'comarca_id' => $vitoria->id, 'endereco' => $endereco]);
    No::factory()->create(['local_id' => $forumVitoria->id, 'nome' => 'Cartório de Notas', 'ordem_num' => 1]);

    $serra = Comarca::factory()->create(['nome' => 'Serra', 'codigo_ibge' => '3205002']);
    $forumSerra = Local::factory()->create(['nome' => 'Fórum de Serra', 'comarca_id' => $serra->id, 'endereco' => $endereco]);
    Contato::factory()->create([
        'local_id' => $forumSerra->id,
        'descricao' => 'Cartório de Registro',
        'valor' => '(27) 3333-0000',
    ]);

    // De fora: tem fórum, mas nada com o termo da busca.
    $cariacica = Comarca::factory()->create(['nome' => 'Cariacica', 'codigo_ibge' => '3201308']);
    $forumCariacica = Local::factory()->create(['nome' => 'Fórum de Cariacica', 'comarca_id' => $cariacica->id, 'endereco' => $endereco]);
    No::factory()->create(['local_id' => $forumCariacica->id, 'nome' => 'Vara Cível', 'ordem_num' => 1]);

    $sede = Local::factory()->sede()->create(['endereco' => $endereco]);
    No::factory()->create(['local_id' => $sede->id, 'nome' => 'Cartório da Presidência', 'ordem_num' => 1]);
}

/**
 * O `#malha-dados` da página, decodificado. O Blade escapa `"` e `'` com
 * JSON_HEX_*; o json_decode desfaz.
 *
 * @return array<string, mixed>
 */
function destaque_do_mapa(string $html): array
{
    preg_match('/<script type="application\/json" id="malha-dados">(.*?)<\/script>/s', $html, $achado);

    expect($achado)->toHaveCount(2, 'a página da busca precisa do #malha-dados');

    return json_decode($achado[1], true, 512, JSON_THROW_ON_ERROR);
}

it('acende as comarcas do resultado e apaga a que não tem', function () {
    destaque_fixture();

    $html = $this->get('/busca?q=cartorio')->assertOk()->getContent();
    $dados = destaque_do_mapa($html);

    // Vitória pelo nó, Serra pelo contato: os dois tipos caem na comarca do
    // local. Cariacica não tem o termo e não acende.
    expect($dados['destaques'])->toBe(['3205002', '3205309'])
        ->and($dados['destaqueSede'])->toBeTrue()
        ->and($html)->toContain('legenda-anel');
});

it('acende pela comarca e pelo local, cada um na própria chave', function () {
    destaque_fixture();

    $pelaComarca = destaque_do_mapa($this->get('/busca?q=vitoria')->assertOk()->getContent());
    $peloLocal = destaque_do_mapa($this->get('/busca?q=cariacica')->assertOk()->getContent());

    expect($pelaComarca['destaques'])->toBe(['3205309'])
        ->and($peloLocal['destaques'])->toBe(['3201308']);
});

it('mostra a faixa da Sede quando o resultado inteiro cai nela', function () {
    destaque_fixture();

    $this->get('/busca?q=presidencia')
        ->assertOk()
        ->assertSee('aviso-sede', false)
        ->assertSee('Resultado na Sede Administrativa', false)
        ->assertSee(route('local', 'MUN0000'), false);
});

it('não mostra a faixa quando alguma comarca acendeu', function () {
    destaque_fixture();

    $this->get('/busca?q=cartorio')
        ->assertOk()
        ->assertDontSee('aviso-sede', false)
        ->assertDontSee('Resultado na Sede Administrativa', false);
});

it('não acende nada quando a busca não acha nada', function () {
    destaque_fixture();

    $html = $this->get('/busca?q=zzzzz')->assertOk()->getContent();
    $dados = destaque_do_mapa($html);

    expect($dados['destaques'])->toBe([])
        ->and($dados['destaqueSede'])->toBeFalse()
        ->and($html)->not->toContain('aviso-sede')
        ->and($html)->not->toContain('legenda-anel');
});
