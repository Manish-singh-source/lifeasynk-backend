<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Plan extends Model { protected $fillable = ['id','name','monthly_paise','yearly_paise','modules','limits','status']; protected function casts(): array { return ['modules'=>'array','limits'=>'array','monthly_paise'=>'integer','yearly_paise'=>'integer']; } public function customerPlans() { return $this->hasMany(CustomerPlan::class); } }
