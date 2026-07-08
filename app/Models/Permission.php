<?php

namespace App\Models;

use App\Traits\CommonPaginationTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permission extends \Spatie\Permission\Models\Permission
{
    use HasFactory,CommonPaginationTrait;
    public static function defaultPermissions()
    {
        return [
            'view_users',
            'add_users',
            'edit_users',
            'delete_users',
            'restore_users',
            'block_users',
            'view_roles',
            'add_roles',
            'edit_roles',
            'delete_roles',
            'restore_roles',
            'view_backups',
            'add_backups',
            'create_backups',
            'download_backups',
            'delete_backups',
        ];
    }
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = strtolower($value);
    }
    public function scopePermissionSearch($query, $value)
    {
        $value = trim($value);
        $query->where('name', 'like', "%{$value}%");
    }
}
