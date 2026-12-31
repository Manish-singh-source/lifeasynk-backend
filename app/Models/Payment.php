<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model { use HasUuids; protected $fillable = ['user_id','customer_plan_id','provider_ref','invoice_number','amount_paise','tax_paise','status','failure_reason','refunded_paise']; protected function casts(): array { return ['amount_paise'=>'integer','tax_paise'=>'integer','refunded_paise'=>'integer']; } public function user() { return $this->belongsTo(User::class); } public function customerPlan() { return $this->belongsTo(CustomerPlan::class); } public function refunds() { return $this->hasMany(Refund::class); } }
