<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends \Spatie\Permission\Models\Role
{
    use HasFactory;


    public function setNameAttribute($value)
    {
        $this->attributes['name'] = strtolower($value);
    }
    public function scopeRoleSearch($query, $value)
    {
        $value = trim($value);
        $query->where('name', 'like', "%{$value}%");
    }
}
