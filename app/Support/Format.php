<?php

namespace App\Support;

class Format
{
    public const PHONE_MASK = '(99) 9 9999-9999';

    public const CPF_MASK = '999.999.999-99';

    /** 47999998888 -> (47) 9 9999-8888 */
    public static function phone(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return preg_replace('/^(\d{2})(\d)(\d{4})(\d{4})$/', '($1) $2 $3-$4', $digits);
    }

    /** 11122233344 -> 111.222.333-44 */
    public static function cpf(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $digits);
    }
}
