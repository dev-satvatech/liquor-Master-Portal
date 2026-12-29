<?php

namespace App\Enums;

enum LoginResult: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Signed in',
            self::Failed => 'Wrong details',
            self::Blocked => 'No access',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Failed => 'danger',
            self::Blocked => 'warning',
        };
    }
}
