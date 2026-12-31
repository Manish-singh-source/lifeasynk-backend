<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AppSetting extends Model { protected $fillable = ['modules','min_version']; protected function casts(): array { return ['modules'=>'array']; } }
