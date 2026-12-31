<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_at' => 'immutable_datetime', 'answered_at' => 'immutable_datetime', 'used' => 'float'];
    }
}
