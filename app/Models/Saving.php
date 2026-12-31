<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Saving extends Record
{
    use SoftDeletes;

    protected $table = 'savings';

    protected function casts(): array
    {
        return ['value_paise' => 'integer', 'target_paise' => 'integer', 'monthly_paise' => 'integer', 'monthly_day' => 'integer'];
    }
}
