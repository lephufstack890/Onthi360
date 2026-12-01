# Đồng bộ người dùng math-web ⇄ Onthi360

Hai hệ thống giữ **cùng một danh sách tài khoản**. Tạo, sửa, đổi mật khẩu, gán vai trò, khóa, xóa hoặc khôi phục tài khoản ở bên nào thì bên kia cập nhật theo, thường chỉ sau vài giây.
Mã nguồn hai bên giống nhau. Chỉ khác `app/Services/UserSync/UserSyncMapping.php`, vì tỉnh/thành và vai trò riêng của mỗi bên không giống nhau.

## Dữ liệu được đồng bộ

| Trường | Ghi chú |
|---|---|
| `sync_uid` | Mã chung (UUID) để nhận ra cùng một người ở hai bên. Lần đầu, hai bên ghép tài khoản theo **email**. |
| Họ tên, email, số điện thoại, ngôn ngữ | Số điện thoại đã thuộc người khác ở bên nhận thì giữ số cũ (không ghi đè). |
| Mật khẩu | Gửi nguyên chuỗi đã băm (bcrypt) → đăng nhập hai bên bằng cùng một mật khẩu. |
| Trạng thái (`active`/`suspended`), đã xác thực email | |
| Tỉnh/thành | math-web dùng 34 tỉnh mới, Onthi360 dùng 63 tỉnh cũ. Tỉnh cũ tự quy đổi sang tỉnh mới. Tên không quy đổi được thì giữ tỉnh đang lưu. |
| Vai trò | Chỉ các vai trò trong `USER_SYNC_ROLES` (mặc định `student,parent,teacher`). Vai trò quản trị (admin, super_admin, editor) **không** đồng bộ, mỗi bên tự cấp. Vai trò riêng của math-web (`center_admin`) luôn được giữ nguyên. |
| Xóa / khôi phục | Xóa bên này → bên kia xóa mềm (vẫn khôi phục được). |

**Không đồng bộ:**
- Ví MathToken / token
- Ảnh đại diện
- Liên kết phụ huynh – con
- Hồ sơ giáo viên
- Trung tâm
- Lớp học
- Bài làm

Giáo viên tạo ở math-web sang Onthi360 sẽ có vai trò giáo viên. Tuy vậy họ vẫn cần Ban quản trị Onthi360 **duyệt hồ sơ giáo viên** như bình thường.

**Xung đột:** khi cùng một người được sửa ở cả hai bên, bản có `updated_at` mới hơn được giữ. Bên đang giữ bản mới hơn sẽ tự gửi lại bản đó sang bên kia.

## API (hai bên đều có)

Mọi yêu cầu phải ký HMAC-SHA256 bằng khóa chung `USER_SYNC_SECRET`. Mỗi yêu cầu gửi kèm 3 header:
- `X-Sync-Time`: unix time; chỉ chấp nhận lệch tối đa 5 phút.
- `X-Sync-Signature`: `hex(hmac_sha256(secret, time + "\n" + METHOD + "\n" + đường_dẫn_kèm_query + "\n" + body))`.
- `X-Sync-Source`: tên hệ thống gửi (ghi log).

Yêu cầu sai chữ ký hoặc quá hạn sẽ nhận `401`. Bên nhận chưa cấu hình đồng bộ thì trả `503`.

- `GET /api/user-sync/v1/users?since=2026-12-01T00:00:00+07:00&cursor=…&limit=200`
  - Trả danh sách người dùng (kể cả đã xóa), xếp theo `updated_at`.
  - Còn trang sau thì có `next_cursor`.
  - Bỏ `since` để lấy **toàn bộ**.
- `POST /api/user-sync/v1/users` với body `{"users":[{…}]}`
  - Tối đa 100 người dùng mỗi lần.
  - Trả về `{"results":[{"sync_uid":"…","status":"applied|stale|skipped|error","message":"…"}]}`.

Mỗi người dùng có dạng:

```json
{"sync_uid":"…","name":"…","email":"…","phone":"…","province":"…","locale":"vi","status":"active",
 "email_verified_at":null,"password":"$2y$12$…","roles":["student"],
 "created_at":"…","updated_at":"…","deleted_at":null}
```

## Cách chạy

**Gửi đi:**
1. Mỗi khi tài khoản thay đổi, `UserSyncObserver` (và `RoleUser` khi đổi vai trò) ghi người đó vào bảng `user_sync_outbox`.
2. Ngay sau khi trả trang cho người dùng, hệ thống gửi luôn sang bên kia.
3. Nếu mạng lỗi, lệnh `users:sync-push` (chạy mỗi phút) gửi lại. Khoảng cách giữa các lần thử giãn dần 2, 4, 8… phút, tối đa 60 phút.

**Kéo về (lưới an toàn):** lệnh `users:sync-pull` chạy mỗi 10 phút, kéo các thay đổi kể từ lần kéo trước.

Hai lệnh trên cần cron `* * * * * php artisan schedule:run`. Cả hai hệ thống đều đã có sẵn cron này.

## Cài đặt (làm ở CẢ HAI bên)

1. Đưa mã lên, rồi chạy `php artisan migrate --force`. Lệnh này thêm cột `users.sync_uid` và bảng `user_sync_outbox`, đồng thời cấp mã cho tài khoản sẵn có.
2. Tạo **một** khóa bí mật:

   ```
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

3. Thêm vào `.env` của hai bên. Khóa giống hệt nhau; `USER_SYNC_PEER_URL` trỏ sang bên kia:

   ```
   # math-web
   USER_SYNC_PEER_URL=https://<tên-miền-Onthi360>
   USER_SYNC_SECRET=<khóa vừa tạo>

   # Onthi360
   USER_SYNC_PEER_URL=https://toan.onthi360.vn
   USER_SYNC_SECRET=<khóa vừa tạo>
   ```

4. Chạy `php artisan config:cache` (nếu dùng cache cấu hình) ở cả hai bên.
5. Ghép dữ liệu lần đầu, chạy trên **math-web**:
   - `php artisan users:sync-pull --all`: lấy toàn bộ người dùng Onthi360 về. Tài khoản trùng email được ghép làm một.
   - `php artisan users:sync-push --all`: gửi toàn bộ người dùng math-web sang Onthi360.

   Sau bước này hai bên khớp nhau. Từ đây mọi thay đổi tự đồng bộ.

## Lưu ý

- **Tài khoản trùng email** có ở cả hai bên từ trước sẽ được ghép làm một. Bản sửa gần nhất được giữ, **kể cả mật khẩu**. Người dùng đăng nhập bằng mật khẩu của bản mới hơn.
- **Bảo mật:** API trả cả chuỗi băm mật khẩu. Vì vậy:
  - Bắt buộc chạy qua **https**.
  - Giữ kín `USER_SYNC_SECRET`.
  - Đổi khóa thì phải đổi ở cả hai bên cùng lúc.
- **Kiểm tra hàng đợi:** `php artisan users:sync-push` in ra số dòng còn chờ và lỗi gần nhất. Bảng `user_sync_outbox` lưu lỗi trong cột `last_error`.
- **Tắt đồng bộ:** xóa `USER_SYNC_PEER_URL` khỏi `.env`, rồi chạy `php artisan config:cache`.
