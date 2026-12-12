<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** Acesso e validação da ficha definida em config/anamnese.php. */
class Anamnese
{
    /** @return Collection<int, array<string, mixed>> */
    public static function questions(): Collection
    {
        return collect(config('anamnese.sections'))->flatMap(fn ($s) => $s['questions']);
    }

    public static function sections(): array
    {
        return config('anamnese.sections');
    }

    /** Estrutura inicial vazia ($answers do formulário). */
    public static function blank(): array
    {
        return self::questions()->mapWithKeys(fn ($q) => [
            $q['key'] => $q['type'] === 'yesno' ? ['value' => '', 'detail' => ''] : '',
        ])->all();
    }

    public static function rules(): array
    {
        $rules = [];

        foreach (self::questions() as $q) {
            $required = $q['required'] ? 'required' : 'nullable';
            $key = "answers.{$q['key']}";

            match ($q['type']) {
                'yesno' => $rules += [
                    "{$key}.value" => [$required, 'in:Sim,Não'],
                    "{$key}.detail" => ['nullable', 'string', 'max:1000'],
                ],
                'select' => $rules[$key] = [$required, 'in:'.implode(',', $q['options'])],
                'scale' => $rules[$key] = [$required, 'integer', 'between:0,10'],
                'textarea' => $rules[$key] = [$required, 'string', 'max:3000'],
                default => $rules[$key] = [$required, 'string', 'max:500'],
            };
        }

        return $rules;
    }

    public static function attributeNames(): array
    {
        $names = [];

        foreach (self::questions() as $q) {
            $names["answers.{$q['key']}"] = 'esta pergunta';
            $names["answers.{$q['key']}.value"] = 'esta pergunta';
            $names["answers.{$q['key']}.detail"] = 'o detalhe';
        }

        return $names;
    }

    /** Texto legível de uma resposta (para a tela de avaliação). */
    public static function display(array $question, mixed $answer): string
    {
        if ($question['type'] === 'yesno') {
            $value = $answer['value'] ?? '';
            $detail = trim($answer['detail'] ?? '');

            return $value === '' ? '—' : ($detail !== '' ? "{$value} — {$detail}" : $value);
        }

        return filled($answer) || $answer === '0' || $answer === 0
            ? (string) $answer.($question['type'] === 'scale' ? ' / 10' : '')
            : '—';
    }
}
