<?php

/*
| Đồng bộ tài khoản người dùng hai chiều giữa math-web và Onthi360 (xem docs/USER-SYNC.md).
| Hai bên dùng CHUNG một khóa bí mật USER_SYNC_SECRET (ký HMAC mọi yêu cầu). Thiếu URL hoặc khóa = tắt đồng bộ.
*/
return [
    // Tên hệ thống này (ghi vào header X-Sync-Source, để log).
    'source' => env('USER_SYNC_SOURCE', 'onthi360'),

    // Địa chỉ gốc của hệ thống bên kia, vd. https://toan.onthi360.vn (không có / ở cuối).
    'peer_url' => rtrim((string) env('USER_SYNC_PEER_URL', ''), '/'),

    // Khóa bí mật dùng chung (chuỗi ngẫu nhiên >= 32 ký tự, GIỐNG HỆT nhau ở hai bên).
    'secret' => (string) env('USER_SYNC_SECRET', ''),

    'timeout' => (int) env('USER_SYNC_TIMEOUT', 10),

    // Vai trò được đồng bộ. Mặc định KHÔNG đồng bộ quyền quản trị (admin/super_admin/editor):
    // mỗi hệ thống tự cấp quyền quản trị của mình. Muốn đồng bộ cả quyền quản trị thì thêm vào đây ở CẢ HAI bên.
    'roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('USER_SYNC_ROLES', 'student,parent,teacher'))))),

    // Lệch giờ tối đa giữa hai máy chủ khi kiểm tra chữ ký (giây).
    'max_skew' => 300,
];
