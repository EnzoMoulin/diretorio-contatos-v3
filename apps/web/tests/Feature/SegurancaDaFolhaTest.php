<?php

use App\Filament\Resources\Comarcas\Pages\EditComarca;
use App\Filament\Resources\Locais\Pages\EditLocal;
use App\Models\Comarca;
use App\Models\Local;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('escapa < e > no topo CSS da folha impressa do local e da comarca', function () {
    $comarca = Comarca::factory()->create([
        'chave' => 'MUN0001',
        'nome' => 'Comarca </style><script>alert(1)</script>',
    ]);
    $local = Local::factory()->create([
        'chave' => 'FOR0001',
        'nome' => 'Fórum </style><script>alert(1)</script>',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
    ]);
    Local::factory()->create([
        'chave' => 'FOR0002',
        'nome' => 'Segundo Fórum',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
    ]);

    $this->get('/local/'.$local->chave)
        ->assertOk()
        ->assertSee('\3C /style\3E', false)
        ->assertDontSee('</style><script>alert(1)</script>', false);

    $this->get('/comarca/'.$comarca->chave)
        ->assertOk()
        ->assertSee('\3C /style\3E', false)
        ->assertDontSee('</style><script>alert(1)</script>', false);
});

it('recusa < e > no nome de local e de comarca pelo formulário do painel', function () {
    $admin = Usuario::factory()->admin()->create();
    $local = Local::factory()->create([
        'chave' => 'FOR0001',
        'nome' => 'Fórum Válido',
        'endereco' => 'Rua A, 1',
        'cep' => '29000-000',
        'email' => '',
        'observacao' => '',
        'ordem_num' => 1,
        'ordem_idx' => 0,
    ]);
    $comarca = Comarca::factory()->create(['nome' => 'Comarca Válida']);

    $this->actingAs($admin);

    Livewire::test(EditLocal::class, ['record' => $local->getRouteKey()])
        ->fillForm(['nome' => 'Fórum <script>'])
        ->call('save')
        ->assertHasFormErrors(['nome']);

    Livewire::test(EditComarca::class, ['record' => $comarca->getRouteKey()])
        ->fillForm(['nome' => 'Comarca > teste'])
        ->call('save')
        ->assertHasFormErrors(['nome']);
});
