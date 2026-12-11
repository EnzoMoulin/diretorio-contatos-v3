<?php

use App\Models\TelefoneUtil;

/**
 * Telefones úteis — fatia 3, passo 5 da #75.
 *
 * A lista é a única tela de consulta sem comarca: o teste confere a ordem do
 * seed, o valor mascarado (não disca) e a regra de procedência — selo só com
 * fonte **e** data, a mesma de `ObterContato`.
 */
it('lista os telefones úteis na ordem do seed e não disca valor mascarado', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0002',
        'nome' => 'Central de ajuda',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 2,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Detran',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-0000',
        'ordem_idx' => 1,
        'fonte' => 'Portal do Detran',
        'vigente_desde' => '2026-03-01',
    ]);

    $this->get('/uteis')
        ->assertOk()
        ->assertSee('Telefones úteis')
        ->assertSeeInOrder(['Detran', 'Central de ajuda'])
        ->assertSee('Detran')
        ->assertSee('(27) 3232-0000')
        ->assertSee('Central de ajuda')
        ->assertSee('(27) 3232-XXXX')
        ->assertSee('Portal do Detran · desde 03/2026')
        ->assertSee('href="tel:2732320000"', false)
        ->assertSee('1 número mascarado');
});

it('avisa quando nenhum telefone útil tem procedência e não inventa discador', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0009',
        'nome' => 'Ouvidoria',
        'valor' => '(27) 3232-XXXX',
    ]);

    $this->get('/uteis')
        ->assertOk()
        ->assertSee('Nenhum destes números tem documento de origem')
        ->assertDontSee('href="tel:', false)
        ->assertDontSee('Portal do Detran');
});

it('diz quando a base não tem telefone útil', function () {
    $this->get('/uteis')
        ->assertOk()
        ->assertSee('Nenhum telefone útil cadastrado nesta base.');
});
