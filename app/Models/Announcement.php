<?php

namespace App\Models;

class Announcement extends Record
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['sent_at' => 'immutable_datetime', 'recipients' => 'integer'];
    }
}
