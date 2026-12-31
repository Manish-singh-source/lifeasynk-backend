<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['device_id', 'name', 'platform', 'push_token'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
