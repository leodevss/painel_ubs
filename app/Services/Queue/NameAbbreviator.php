<?php

namespace App\Services\Queue;

use Illuminate\Support\Str;

/**
 * "Maria da Silva Souza" -> "MARIA S."
 * Primeiro nome + inicial do último sobrenome. Nunca o nome completo.
 */
class NameAbbreviator
{
    public function abbreviate(string $name): string
    {
        $parts = preg_split('/\s+/u', trim(Str::squish($name))) ?: [];
        $parts = array_values(array_filter($parts, fn ($p) => $p !== ''));

        if ($parts === []) {
            return '';
        }

        $first = mb_strtoupper($parts[0]);

        if (count($parts) === 1) {
            return $first;
        }

        $last = $parts[count($parts) - 1];

        return $first.' '.mb_strtoupper(mb_substr($last, 0, 1)).'.';
    }
}
