<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'due_day' => 'integer', 'remind_days' => 'integer'];
    }
}
