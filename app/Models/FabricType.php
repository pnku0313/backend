<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FabricType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status',
    ];
}
