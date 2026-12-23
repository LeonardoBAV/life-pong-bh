<?php

namespace App\Support;

class Telefone
{
    public static function normalizar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', $valor) ?? '';

        if ($digitos === '') {
            return null;
        }

        if (str_starts_with($digitos, '55') && strlen($digitos) >= 12) {
            $digitos = substr($digitos, 2);
        }

        return $digitos;
    }

    public static function pareceEmail(string $valor): bool
    {
        return str_contains($valor, '@');
    }
}
