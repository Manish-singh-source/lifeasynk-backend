<?php

namespace App\Models;

class SupportRequest extends Record
{
    protected function casts(): array
    {
        return ['shared' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function messages()
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }
}
