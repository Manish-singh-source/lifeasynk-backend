<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'paid_paise' => 'integer', 'due_day' => 'integer', 'auto_pay' => 'boolean'];
    }
}
