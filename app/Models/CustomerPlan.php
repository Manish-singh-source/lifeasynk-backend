<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class CustomerPlan extends Model { use HasUuids; protected $fillable = ['user_id','plan_id','status','cycle','price_paise','started_at','renews_at','trial_ends_at','grace_ends_at','upgraded_at','cancelled_at','next']; protected function casts(): array { return ['started_at'=>'datetime','renews_at'=>'datetime','trial_ends_at'=>'datetime','grace_ends_at'=>'datetime','upgraded_at'=>'datetime','cancelled_at'=>'datetime','next'=>'array','price_paise'=>'integer']; } public function user() { return $this->belongsTo(User::class); } public function plan() { return $this->belongsTo(Plan::class); } public function payments() { return $this->hasMany(Payment::class); } }
