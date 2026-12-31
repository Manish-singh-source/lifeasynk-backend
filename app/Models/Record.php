<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Base for domain records. Attributes are always built field by field, never taken straight from a request. */
abstract class Record extends Model
{
    use HasUuids;

    protected $guarded = [];
}
