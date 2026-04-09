<?php declare(strict_types=1);

namespace App\Support;

enum PermissionScope: string
{
    case Own = 'own';
    case Branch = 'branch';
    case All = 'all';

    public function rank(): int
    {
        return match ($this) {
            self::Own => 1,
            self::Branch => 2,
            self::All => 3,
        };
    }

    public static function fromString(string $value): self
    {
        return match ($value) {
            'own' => self::Own,
            'branch' => self::Branch,
            'all' => self::All,
            default => throw new \InvalidArgumentException('Scope tidak valid.'),
        };
    }
}