<?php

namespace App\Models;

use App\Services\UserSync\UserSync;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Bảng nối role_user. Dùng lớp pivot riêng để bắt sự kiện gán / gỡ vai trò (attach, detach, sync)
 * và báo cho bộ đồng bộ người dùng — đổi vai trò không làm thay đổi bảng users nên không có sự kiện nào khác.
 */
class RoleUser extends Pivot
{
    protected $table = 'role_user';

    public $incrementing = true;

    protected static function booted(): void
    {
        static::created(fn (self $p) => UserSync::rolesChanged((int) $p->user_id));
        static::deleted(fn (self $p) => UserSync::rolesChanged((int) $p->user_id));
    }
}
