<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class LocaisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `tipo` é comparado normalizado, como em `ContatosRequest`: `forum` e
     * `FORUM` são a mesma linha do banco, e recusar a variação de caixa criaria
     * 422 que o cliente não entende. `comarca` sobe para maiúscula porque a
     * chave é sempre `MUN####`.
     */
    protected function prepareForValidation(): void
    {
        foreach (['tipo', 'comarca'] as $campo) {
            $valor = $this->input($campo);

            if (is_string($valor)) {
                $this->merge([$campo => strtoupper(trim($valor))]);
            }
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'comarca' => ['nullable', 'string', 'regex:/^MUN[0-9]{4}$/'],
            'tipo' => ['nullable', 'string', Rule::in(['FORUM', 'SEDE'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'comarca.regex' => 'Comarca inválida: use a chave MUN#### (a Sede é o local MUN0000).',
            'tipo.in' => 'Tipo de local inválido: use FORUM ou SEDE.',
        ];
    }
}
