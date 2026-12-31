<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class MoneyEntry extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['amount_paise' => 'integer'];
    }
}
