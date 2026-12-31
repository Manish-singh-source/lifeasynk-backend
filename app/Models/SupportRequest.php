<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class SupportRequest extends Model { use HasUuids; protected $fillable = ['user_id','subject','status','shared']; protected function casts(): array { return ['shared'=>'array']; } public function user() { return $this->belongsTo(User::class); } public function messages() { return $this->hasMany(SupportMessage::class); } }
