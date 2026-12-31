<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class Medicine extends Model { use HasUuids; protected $fillable = ['id','user_id','name','amount','unit','note','repeat','weekdays','month_day','times','stock']; protected function casts(): array { return ['amount'=>'decimal:2','stock'=>'decimal:2','weekdays'=>'array','times'=>'array','month_day'=>'integer']; } public function user() { return $this->belongsTo(User::class); } public function logs() { return $this->hasMany(MedicineLog::class); } }
