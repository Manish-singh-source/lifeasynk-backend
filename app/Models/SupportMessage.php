<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class SupportMessage extends Model { use HasUuids; protected $fillable = ['support_request_id','admin_id','user_id','author','from','body']; public function request() { return $this->belongsTo(SupportRequest::class,'support_request_id'); } }
