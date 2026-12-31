<?php

namespace App\Models;

class Task extends Record
{
    protected function casts(): array
    {
        return ['done' => 'boolean', 'done_at' => 'immutable_datetime'];
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }
}
