<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Hàng đợi gửi thay đổi người dùng sang hệ thống bên kia (mỗi người dùng tối đa 1 dòng chờ). Xem App\Services\UserSync\UserSync. */
class UserSyncOutbox extends Model
{
    protected $table = 'user_sync_outbox';

    protected $fillable = ['user_id', 'sync_uid', 'email', 'revision', 'attempts', 'last_error', 'available_at'];

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'attempts' => 'integer', 'revision' => 'integer'];
    }
}
