<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Policy extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['cover_paise' => 'integer', 'premium_paise' => 'integer', 'due_day' => 'integer'];
    }
}
