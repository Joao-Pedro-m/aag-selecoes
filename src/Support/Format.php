<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

final class Format
{
    /**
     * RNF02: Mascara CPF em listagens públicas para conformidade com a LGPD (ex.: ***.456.789-**).
     */
    public static function maskCpf(string $cpf): string
    {
        $digits = preg_replace('/\D+/', '', $cpf) ?? '';
        if (strlen($digits) !== 11) {
            return '***.***.***-**';
        }
        return sprintf('***.%s.%s-**', substr($digits, 3, 3), substr($digits, 6, 3));
    }

    public static function formatCpf(string $cpf): string
    {
        $digits = preg_replace('/\D+/', '', $cpf) ?? '';
        if (strlen($digits) !== 11) {
            return $cpf;
        }
        return sprintf(
            '%s.%s.%s-%s',
            substr($digits, 0, 3),
            substr($digits, 3, 3),
            substr($digits, 6, 3),
            substr($digits, 9, 2)
        );
    }

    public static function brl(float $value): string
    {
        return 'R$ ' . number_format($value, 2, ',', '.');
    }

    public static function score(?float $value, int $decimals = 1): string
    {
        if ($value === null) {
            return '—';
        }
        return number_format($value, $decimals, ',', '.');
    }

    public static function dateBr(?string $isoDate): string
    {
        if (!$isoDate) {
            return '—';
        }
        try {
            $dt = new DateTimeImmutable($isoDate);
            return $dt->format('d/m/Y');
        } catch (\Throwable) {
            return $isoDate;
        }
    }

    public static function dateTimeBr(?string $isoDateTime): string
    {
        if (!$isoDateTime) {
            return '—';
        }
        try {
            $dt = new DateTimeImmutable($isoDateTime);
            return $dt->format('d/m/Y H:i:s');
        } catch (\Throwable) {
            return $isoDateTime;
        }
    }

    public static function ageInYears(string $birthDate, string $referenceDate = '2026-06-01'): int
    {
        try {
            $birth = new DateTimeImmutable($birthDate);
            $ref = new DateTimeImmutable($referenceDate);
            return $birth->diff($ref)->y;
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
