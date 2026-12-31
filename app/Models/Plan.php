<?php

namespace App\Models;

class Plan extends Record
{
    protected function casts(): array
    {
        return ['modules' => 'array', 'limits' => 'array', 'monthly_paise' => 'integer', 'yearly_paise' => 'integer'];
    }

    public $incrementing = false;

    public function uniqueIds(): array
    {
        return [];
    }

    public function getKeyType(): string
    {
        return 'string';
    }
}
