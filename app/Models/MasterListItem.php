<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
class MasterListItem extends Model { use HasUuids; protected $fillable = ['kind','name','hidden']; protected function casts(): array { return ['hidden'=>'boolean']; } }
