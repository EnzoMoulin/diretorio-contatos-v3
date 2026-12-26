<?php

namespace App\Filament\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Entrada do painel (`/admin/login`) com a identidade do Ramal.
 *
 * A view própria (`filament.auth.login`) assume a moldura visual e não
 * renderiza o schema do formulário: os componentes abaixo continuam valendo
 * para o `wire:model`, o estado do Livewire e as mensagens de validação em
 * português. O layout próprio (`filament.auth.layout`) usa só a casca do
 * Filament (CSS, scripts e notificações) e entrega o corpo inteiro à view.
 */
class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    protected static string $layout = 'filament.auth.layout';

    public function getTitle(): string|Htmlable
    {
        return 'Entrar';
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Entrar no painel';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('E-mail')
            ->email()
            ->required()
            ->autocomplete('username')
            ->validationMessages([
                'required' => 'Informe seu e-mail.',
                'email' => 'Digite um e-mail válido.',
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Senha')
            ->password()
            ->required()
            ->autocomplete('current-password')
            ->validationMessages([
                'required' => 'Informe sua senha.',
            ]);
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label('Lembrar de mim');
    }

    protected function throwFailureValidationException(): never
    {
        // Chave própria, fora dos campos: o aviso de credenciais vale para o
        // par e-mail + senha, então aparece como alerta no topo do formulário,
        // sem pintar de vermelho só o campo de e-mail (que pode estar certo).
        throw ValidationException::withMessages([
            'credenciais' => 'E-mail ou senha incorretos. Confira os dados e tente novamente.',
        ]);
    }

    protected function getRateLimitedNotification(TooManyRequestsException $exception): ?Notification
    {
        $segundos = max(1, $exception->secondsUntilAvailable);

        return Notification::make()
            ->title('Muitas tentativas de acesso')
            ->body("Aguarde {$segundos} segundos antes de tentar novamente.")
            ->danger();
    }
}
