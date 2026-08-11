<?php

namespace App\Support;

/**
 * Formatação de quantidade de material.
 *
 * O estoque é decimal (kg, ml, gramas), mas mostrar "3,000 un" onde cabe "3 un" polui a
 * leitura. Aqui a casa decimal só aparece quando existe de fato.
 */
class Quantity
{
    public static function format(float|string|null $value, ?string $unit = null): string
    {
        $numero = round((float) $value, 3);

        $casas = match (true) {
            fmod($numero, 1) === 0.0 => 0,
            fmod($numero * 10, 1) === 0.0 => 1,
            fmod($numero * 100, 1) === 0.0 => 2,
            default => 3,
        };

        $formatado = number_format($numero, $casas, ',', '.');

        return $unit ? "{$formatado} {$unit}" : $formatado;
    }
}
