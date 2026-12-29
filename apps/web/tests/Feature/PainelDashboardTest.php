<?php

use App\Actions\ConcederAcesso;
use App\Filament\Pages\Conferencia;
use App\Filament\Pages\Historico;
use App\Filament\Pages\Pedidos;
use App\Filament\Resources\Comarcas\ComarcaResource;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Filament\Resources\Locais\LocalResource;
use App\Filament\Resources\Nos\NoResource;
use App\Filament\Resources\Uteis\UtilResource;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Filament\Widgets\FilaDeTrabalho;
use App\Filament\Widgets\ResumoDaBase;
use App\Filament\Widgets\UltimasMudancas;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Historico as RegistroHistorico;
use App\Models\Local;
use App\Models\No;
use App\Models\Pedido;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('troca o cartão de boas-vindas pelos widgets do dashboard', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Visão geral')
        ->assertDontSee('Painel de Controle')
        ->assertSee('Resumo da base')
        ->assertSee('Fila de trabalho')
        ->assertSee('Últimas mudanças')
        ->assertDontSee('Bem-vindo');

    expect(array_values(Filament::getWidgets()))
        ->toBe([ResumoDaBase::class, FilaDeTrabalho::class, UltimasMudancas::class]);
});

it('conta a base inteira no resumo do ADMIN, com um cartão por lista', function () {
    $comarcas = Comarca::factory()->count(3)->create();
    $locais = Local::factory()->count(2)->create(['comarca_id' => $comarcas[0]->id]);
    No::factory()->count(4)->create(['local_id' => $locais[0]->id]);
    Contato::factory()->count(5)->create(['local_id' => $locais[0]->id]);
    TelefoneUtil::factory()->count(2)->create();
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ResumoDaBase::class)
        ->assertSeeInOrder([
            'Comarcas', '3',
            'Locais', '2',
            'Unidades', '4',
            'Contatos', '5',
            'Telefones úteis', '2',
            'Usuários', '1',
        ])
        ->assertSeeHtml('href="'.ComarcaResource::getUrl().'"')
        ->assertSeeHtml('href="'.LocalResource::getUrl().'"')
        ->assertSeeHtml('href="'.NoResource::getUrl().'"')
        ->assertSeeHtml('href="'.ContatoResource::getUrl().'"')
        ->assertSeeHtml('href="'.UtilResource::getUrl().'"')
        ->assertSeeHtml('href="'.UsuarioResource::getUrl().'"');
});

it('limita o resumo ao escopo do gestor e esconde os Telefones úteis', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $localA = Local::factory()->create(['comarca_id' => $vitoria->id]);
    $localB = Local::factory()->create(['comarca_id' => $vilaVelha->id]);
    No::factory()->count(2)->create(['local_id' => $localA->id]);
    No::factory()->count(1)->create(['local_id' => $localB->id]);
    Contato::factory()->count(3)->create(['local_id' => $localA->id]);
    Contato::factory()->count(2)->create(['local_id' => $localB->id]);
    TelefoneUtil::factory()->count(2)->create();

    $gestor = Usuario::factory()->gestor()->create();
    app(ConcederAcesso::class)->executar($gestor, 'comarca', 'MUN0001', $gestor);

    $this->actingAs($gestor);

    Livewire::test(ResumoDaBase::class)
        ->assertSeeInOrder(['Comarcas', '1', 'Locais', '1', 'Unidades', '2', 'Contatos', '3', 'Usuários', '1'])
        ->assertDontSee('Telefones úteis')
        ->assertDontSeeHtml('href="'.UtilResource::getUrl().'"');
});

it('mostra o progresso da Conferência e os Pedidos aguardando decisão', function () {
    $local = Local::factory()->create();
    Contato::factory()->create(['local_id' => $local->id, 'vigente_desde' => '2024-01-01', 'conferido_em' => now()]);
    Contato::factory()->create(['local_id' => $local->id, 'vigente_desde' => '2024-01-01']);
    Contato::factory()->count(2)->create(['local_id' => $local->id, 'vigente_desde' => null]);
    Pedido::factory()->count(2)->create();
    Pedido::factory()->recusado()->create();
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(FilaDeTrabalho::class)
        ->assertSeeInOrder(['Conferência', '50%', '1 de 2 com documento conferidos · 2 sem documento'])
        ->assertSeeInOrder(['Pedidos de acesso', '2', '2 aguardando decisão · 3 no total'])
        ->assertSeeHtml('href="'.Conferencia::getUrl().'"')
        ->assertSeeHtml('href="'.Pedidos::getUrl().'"');
});

it('mostra travessão na Conferência quando nenhum contato tem documento', function () {
    Contato::factory()->count(2)->create();
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    Livewire::test(FilaDeTrabalho::class)
        ->assertSee('0 de 0 com documento conferidos · 2 sem documento')
        ->assertSee('0 aguardando decisão · 0 no total')
        ->assertSee('—');
});

it('lista as seis últimas mudanças com o atalho para o histórico', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $registros = collect(range(1, 7))->map(fn (int $i): RegistroHistorico => RegistroHistorico::registrar(
        $admin,
        'atualizar',
        'contato',
        sprintf('C%06d', $i),
        ['valor' => 'antes'],
        ['valor' => 'depois '.$i],
    ));

    Livewire::test(UltimasMudancas::class)
        ->assertSee('Últimas mudanças')
        ->assertSeeHtml('href="'.Historico::getUrl().'"')
        ->assertCanSeeTableRecords($registros->slice(1)->reverse()->values(), inOrder: true)
        ->assertCanNotSeeTableRecords([$registros->first()])
        ->assertSee('Atualizar')
        ->assertSee('valor: antes → depois 7')
        ->assertSee(sprintf('%s (admin)', $admin->nome));
});
