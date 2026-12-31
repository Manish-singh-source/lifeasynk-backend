<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class Task extends Model { use HasUuids; protected $fillable = ['id','user_id','title','done','done_at']; protected function casts(): array { return ['done'=>'boolean','done_at'=>'datetime']; } public function user() { return $this->belongsTo(User::class); } }
