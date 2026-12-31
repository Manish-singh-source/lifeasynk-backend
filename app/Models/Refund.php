<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class Refund extends Model { use HasUuids; protected $fillable = ['payment_id','admin_id','amount_paise','reason']; protected function casts(): array { return ['amount_paise'=>'integer']; } public function payment() { return $this->belongsTo(Payment::class); } public function admin() { return $this->belongsTo(Admin::class); } }
