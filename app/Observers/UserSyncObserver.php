<?php

namespace App\Observers;

use App\Models\User;
use App\Services\UserSync\UserSync;
use Illuminate\Support\Str;

/** Mọi thay đổi tài khoản (tạo, sửa, khóa, xóa, khôi phục) -> xếp vào hàng đợi đồng bộ sang hệ thống bên kia. */
class UserSyncObserver
{
    public function creating(User $user): void
    {
        $user->sync_uid ??= (string) Str::uuid();
    }

    public function saved(User $user): void
    {
        UserSync::record($user);
    }

    public function deleted(User $user): void
    {
        UserSync::record($user);
    }

    public function restored(User $user): void
    {
        UserSync::record($user);
    }

    public function forceDeleted(User $user): void
    {
        UserSync::record($user);
    }
}
