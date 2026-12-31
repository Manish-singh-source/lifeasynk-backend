<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Loan extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'emi_paise' => 'integer', 'rate_percent' => 'float', 'months' => 'integer', 'auto_pay' => 'boolean', 'payments' => 'array', 'corrections' => 'array'];
    }
}
