<?php

declare(strict_types=1);

namespace App\Support;

final class Flash
{
    public static function add(string $type, string $title, string $message, ?string $ruleCode = null): void
    {
        $_SESSION['flashes'][] = [
            'type' => $type, // success | error | warning | info
            'title' => $title,
            'message' => $message,
            'rule' => $ruleCode,
        ];
    }

    /**
     * @return array<int, array{type: string, title: string, message: string, rule: ?string}>
     */
    public static function consumeAll(): array
    {
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return $flashes;
    }
}
