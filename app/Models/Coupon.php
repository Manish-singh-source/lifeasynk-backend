<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class Coupon extends Model { use HasUuids; protected $fillable = ['code','kind','value','use_limit','used','ends_at']; protected function casts(): array { return ['ends_at'=>'datetime','value'=>'integer','use_limit'=>'integer','used'=>'integer']; } }
