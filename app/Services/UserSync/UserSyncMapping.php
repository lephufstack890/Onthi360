<?php

namespace App\Services\UserSync;

use App\Support\VietnamProvinces;

/**
 * Phần khác nhau giữa hai hệ thống khi đồng bộ người dùng (bản Onthi360).
 * Onthi360 dùng 63 tỉnh/thành cũ; math-web dùng 34 tỉnh/thành mới (2025). Tên tỉnh mới phần lớn trùng tên tỉnh cũ,
 * riêng "Huế" -> "Thừa Thiên Huế". Tên không có trong danh sách của Onthi360 thì giữ nguyên tỉnh đang lưu.
 */
final class UserSyncMapping
{
    private const NEW_TO_OLD = ['Huế' => 'Thừa Thiên Huế'];

    /** @return list<string> vai trò được đồng bộ (config user_sync.roles). */
    public static function syncedRoles(): array
    {
        return array_values((array) config('user_sync.roles'));
    }

    /** Tỉnh/thành nhận từ bên kia -> giá trị lưu ở đây; false = không rõ, giữ nguyên giá trị hiện có. */
    public static function province(mixed $value): string|false|null
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $v = self::NEW_TO_OLD[$v] ?? $v;

        return in_array($v, VietnamProvinces::options(), true) ? $v : false;
    }
}
