<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class Announcement extends Model { use HasUuids; protected $fillable = ['admin_id','title','message','plan_id','recipients']; protected function casts(): array { return ['recipients'=>'integer']; } public function admin() { return $this->belongsTo(Admin::class); } public function plan() { return $this->belongsTo(Plan::class); } }
