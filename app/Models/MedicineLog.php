<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class MedicineLog extends Model { use HasUuids; protected $fillable = ['medicine_id','user_id','due_at','status','answered_at']; protected function casts(): array { return ['due_at'=>'datetime','answered_at'=>'datetime']; } public function medicine() { return $this->belongsTo(Medicine::class); } }
