<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class ImportantDate extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['day' => 'integer', 'month' => 'integer', 'year' => 'integer', 'remind_days' => 'integer', 'remind_on_day' => 'boolean'];
    }
}
