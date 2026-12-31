<?php

namespace App\Models\Menu;

use App\Enums\CommonStatusEnum;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Spatie\Role;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Menu extends Model
{
    use LogsActivity;

    protected $fillable = [
        'role_id',
        'name',
        'url',
        'icon',
        'order',
        'active_pattern',
        'status',
    ];

    protected $casts = [
        'status' => CommonStatusEnum::class,
    ];

    public static function booted()
    {
        static::saved(function ($menu) {
            HandleInertiaRequests::forgetRoleMenusCache((int) $menu->role_id);
        });
        static::deleted(function ($menu) {
            HandleInertiaRequests::forgetRoleMenusCache((int) $menu->role_id);
        });
    }

    // Get the activity log options.
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['*']);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function subMenu()
    {
        return $this->hasMany(MenuSub::class, 'menu_id')->orderBy('order', 'asc');
    }
}
