<?php

namespace App\Services\UserSync;

use App\Models\Role;
use App\Models\User;
use App\Models\UserSyncOutbox;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Đồng bộ tài khoản người dùng hai chiều với hệ thống bên kia (Onthi360 <-> math-web). Mã giống nhau ở hai bên,
 * chỉ khác UserSyncMapping (tỉnh/thành, vai trò riêng).
 *
 * Cách chạy:
 *  - Đẩy: UserSyncObserver / RoleUser ghi người dùng vừa đổi vào bảng user_sync_outbox; cuối request gửi ngay
 *    (POST /api/user-sync/v1/users), lỗi thì lịch `users:sync-push` (mỗi phút) gửi lại, giãn dần tới 1 giờ.
 *  - Kéo: `users:sync-pull` gọi GET /api/user-sync/v1/users của bên kia, nhận toàn bộ (hoặc từ mốc lần trước) — lưới an toàn
 *    chạy 10 phút/lần và dùng cho lần ghép dữ liệu đầu tiên.
 *  - Nhận diện: sync_uid (UUID chung hai bên); chưa có thì ghép theo email.
 *  - Xung đột: bản nào updated_at mới hơn thì thắng; bản cũ hơn bị bỏ qua và bên mới hơn gửi lại bản của mình.
 *  - Mật khẩu: chuyển nguyên chuỗi băm (hai bên cùng bcrypt) -> đăng nhập bên nào cũng cùng mật khẩu.
 */
final class UserSync
{
    /** Đang ghi dữ liệu nhận từ bên kia: không xếp hàng gửi ngược lại (tránh vòng lặp). */
    public static bool $applying = false;

    private static bool $flushScheduled = false;

    public static function enabled(): bool
    {
        return config('user_sync.peer_url') !== '' && strlen((string) config('user_sync.secret')) >= 16;
    }

    // ───────────── Ghi nhận thay đổi ─────────────

    public static function record(User $user): void
    {
        if (self::$applying || ! self::enabled()) {
            return;
        }
        self::queue($user->id, $user->sync_uid, $user->email);
    }

    public static function rolesChanged(int $userId): void
    {
        if (self::$applying || ! self::enabled()) {
            return;
        }
        // Đổi vai trò = đổi người dùng: nâng updated_at (để so bản mới / cũ) và xếp hàng gửi.
        User::withTrashed()->find($userId)?->touch();
    }

    private static function queue(int $userId, ?string $uid, ?string $email): void
    {
        self::queueRow($userId, $uid, $email);
        self::scheduleFlush();
    }

    private static function queueRow(int $userId, ?string $uid, ?string $email): void
    {
        $row = UserSyncOutbox::query()->where('user_id', $userId)->first();
        $attrs = ['sync_uid' => $uid, 'email' => $email, 'attempts' => 0, 'last_error' => null, 'available_at' => now()];
        $row ? $row->update($attrs + ['revision' => $row->revision + 1]) : UserSyncOutbox::query()->create(['user_id' => $userId, 'revision' => 1] + $attrs);
    }

    private static function scheduleFlush(): void
    {
        if (! self::$flushScheduled && ! app()->runningUnitTests()) {
            self::$flushScheduled = true;
            app()->terminating(function () {
                self::$flushScheduled = false;
                try {
                    self::push(50);
                } catch (Throwable $e) {
                    Log::warning('user-sync: gửi ngay thất bại, lịch users:sync-push sẽ gửi lại', ['error' => $e->getMessage()]);
                }
            });
        }
    }

    // ───────────── Gửi đi (push) ─────────────

    /** Gửi các dòng đến hạn trong hàng đợi. @return array{sent:int, failed:int} */
    public static function push(int $limit = 200): array
    {
        if (! self::enabled()) {
            return ['sent' => 0, 'failed' => 0];
        }
        $sent = $failed = 0;
        $rows = UserSyncOutbox::query()->where('available_at', '<=', now())->orderBy('id')->limit($limit)->get();
        foreach ($rows->chunk(50) as $chunk) {
            $payloads = $chunk->map(fn (UserSyncOutbox $r) => self::snapshotFor($r))->values();
            try {
                $res = self::request('POST', '/api/user-sync/v1/users', ['users' => $payloads->all()]);
            } catch (Throwable $e) {
                $chunk->each(fn ($r) => self::retryLater($r, $e->getMessage()));
                $failed += $chunk->count();

                continue;
            }
            $results = collect($res['results'] ?? [])->keyBy('sync_uid');
            foreach ($chunk as $r) {
                $result = $results->get($r->sync_uid);
                if ($result && $result['status'] !== 'error') {
                    // Chỉ xóa nếu không có thay đổi mới hơn ghi đè vào dòng này trong lúc đang gửi.
                    UserSyncOutbox::query()->whereKey($r->id)->where('revision', $r->revision)->delete();
                    $sent++;
                } else {
                    self::retryLater($r, $result['message'] ?? 'Bên kia không trả kết quả cho người dùng này.');
                    $failed++;
                }
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /** Xếp TOÀN BỘ người dùng (kể cả đã xóa) vào hàng đợi — dùng cho lần ghép đầu tiên. */
    public static function queueAll(): int
    {
        $n = 0;
        User::withTrashed()->select(['id', 'sync_uid', 'email'])->chunkById(500, function ($users) use (&$n) {
            foreach ($users as $u) {
                self::queueRow($u->id, $u->sync_uid, $u->email);
                $n++;
            }
        });

        return $n;
    }

    private static function retryLater(UserSyncOutbox $r, string $error): void
    {
        $attempts = $r->attempts + 1;
        UserSyncOutbox::query()->whereKey($r->id)->where('revision', $r->revision)->update([
            'attempts' => $attempts, 'last_error' => Str::limit($error, 1000),
            'available_at' => now()->addMinutes(min(60, 2 ** min($attempts, 6))),
        ]);
    }

    private static function snapshotFor(UserSyncOutbox $r): array
    {
        $user = User::withTrashed()->find($r->user_id);

        // Đã xóa hẳn khỏi CSDL: chỉ còn mã + email để bên kia xóa theo.
        return $user ? self::snapshot($user) : ['sync_uid' => $r->sync_uid, 'email' => $r->email, 'deleted_at' => now()->toIso8601String(), 'updated_at' => now()->toIso8601String(), 'purged' => true];
    }

    /** Dữ liệu một người dùng gửi sang bên kia (cùng định dạng ở hai bên). */
    public static function snapshot(User $user): array
    {
        $user->loadMissing('roles');
        $synced = UserSyncMapping::syncedRoles();

        return [
            'sync_uid' => $user->sync_uid,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'province' => $user->province,
            'locale' => $user->locale,
            'status' => $user->status instanceof \BackedEnum ? $user->status->value : (string) $user->status,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'password' => $user->getAuthPassword(),
            'avatar_url' => self::absoluteAvatar($user->avatar_path),
            'roles' => $user->roles->pluck('name')->intersect($synced)->values()->all(),
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
            'deleted_at' => $user->deleted_at?->toIso8601String(),
        ];
    }

    // ───────────── Nhận về (apply) ─────────────

    /** Ghi một người dùng nhận từ bên kia. @return array{sync_uid:?string, status:string, message?:string} */
    public static function apply(array $p): array
    {
        $uid = (string) ($p['sync_uid'] ?? '');
        $email = mb_strtolower(trim((string) ($p['email'] ?? '')));
        if (! Str::isUuid($uid) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['sync_uid' => $uid ?: null, 'status' => 'error', 'message' => 'Thiếu sync_uid hoặc email không hợp lệ.'];
        }

        $previous = self::$applying;
        self::$applying = true;
        try {
            return ['sync_uid' => $uid] + \Illuminate\Support\Facades\DB::transaction(fn () => self::applyOne($uid, $email, $p));
        } catch (Throwable $e) {
            Log::warning('user-sync: không ghi được người dùng', ['sync_uid' => $uid, 'error' => $e->getMessage()]);

            return ['sync_uid' => $uid, 'status' => 'error', 'message' => Str::limit($e->getMessage(), 300)];
        } finally {
            self::$applying = $previous;
        }
    }

    private static function applyOne(string $uid, string $email, array $p): array
    {
        $user = User::withTrashed()->where('sync_uid', $uid)->first()
            ?? User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->first();
        $incomingAt = self::time($p['updated_at'] ?? null) ?? now();

        // Bên kia đã xóa hẳn tài khoản.
        if (! empty($p['purged'])) {
            if ($user && ! $user->trashed()) {
                $user->delete();
            }

            return ['status' => $user ? 'applied' : 'skipped'];
        }
        if (! $user && ! empty($p['deleted_at'])) {
            return ['status' => 'skipped', 'message' => 'Tài khoản đã xóa ở bên kia, bên này chưa có.'];
        }

        if ($user) {
            if ($user->sync_uid !== $uid) {
                $user->forceFill(['sync_uid' => $uid])->saveQuietly(); // ghép lần đầu theo email: nhận mã chung của bên kia
            }
            if ($user->updated_at && $user->updated_at->gt($incomingAt)) {
                // Bản ở đây mới hơn: giữ nguyên và gửi bản này sang bên kia.
                self::$applying = false;
                self::queue($user->id, $uid, $user->email);
                self::$applying = true;

                return ['status' => 'stale'];
            }
        }

        $other = User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists();
        if ($other) {
            return ['status' => 'error', 'message' => 'Email '.$email.' đã thuộc một tài khoản khác ở bên này.'];
        }

        $user ??= new User;
        $phone = self::phone($p['phone'] ?? null);
        if ($phone && User::withTrashed()->where('phone', $phone)->when($user->exists, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
            $phone = $user->phone; // số điện thoại đã thuộc người khác ở bên này: giữ số cũ, không ghi đè
        }

        $attrs = [
            'sync_uid' => $uid,
            'name' => Str::limit(trim((string) ($p['name'] ?? '')) ?: $email, 250, ''),
            'email' => $email,
            'phone' => $phone,
            'locale' => in_array($p['locale'] ?? null, ['vi', 'en'], true) ? $p['locale'] : ($user->locale ?? 'vi'),
            'status' => in_array($p['status'] ?? null, ['active', 'suspended'], true) ? $p['status'] : 'active',
            'email_verified_at' => self::time($p['email_verified_at'] ?? null),
        ];
        // Ảnh đại diện: dùng thẳng địa chỉ ảnh bên kia (bản cũ không gửi trường này thì giữ nguyên ảnh đang có).
        if (array_key_exists('avatar_url', $p)) {
            $attrs['avatar_path'] = self::localAvatar($p['avatar_url']);
        }
        $province = UserSyncMapping::province($p['province'] ?? null);
        if ($province !== false) {
            $attrs['province'] = $province;
        }
        $user->forceFill($attrs);

        // Mật khẩu: chép nguyên chuỗi băm (không băm lại). Không hợp lệ thì giữ cũ / tạo ngẫu nhiên cho tài khoản mới.
        $hash = (string) ($p['password'] ?? '');
        if ($hash !== '' && password_get_info($hash)['algo'] !== null) {
            $user->setRawAttributes(array_merge($user->getAttributes(), ['password' => $hash]));
        } elseif (! $user->exists) {
            $user->forceFill(['password' => Str::random(40)]);
        }

        $isNew = ! $user->exists;
        $user->timestamps = false;
        $user->updated_at = $incomingAt;
        if ($isNew) {
            $user->created_at = self::time($p['created_at'] ?? null) ?? $incomingAt;
        }
        $user->save();
        $user->timestamps = true;

        self::syncRoles($user, (array) ($p['roles'] ?? []));

        $deletedAt = self::time($p['deleted_at'] ?? null);
        if ($deletedAt && ! $user->trashed()) {
            $user->delete();
        } elseif (! $deletedAt && $user->trashed()) {
            $user->restore();
        }
        // delete()/restore() nâng updated_at: đặt lại đúng mốc của bên gửi để hai bên khớp nhau.
        User::withTrashed()->whereKey($user->id)->toBase()->update(['updated_at' => $incomingAt]);

        return ['status' => 'applied'];
    }

    private static function syncRoles(User $user, array $incoming): void
    {
        $synced = UserSyncMapping::syncedRoles();
        $wanted = Role::query()->whereIn('name', array_intersect($incoming, $synced))->pluck('id');
        $managed = Role::query()->whereIn('name', $synced)->pluck('id');
        $current = $user->roles()->pluck('roles.id');

        $detach = $current->intersect($managed)->diff($wanted)->values();
        $attach = $wanted->diff($current)->values();
        if ($detach->isNotEmpty()) {
            $user->roles()->detach($detach->all());
        }
        if ($attach->isNotEmpty()) {
            $user->roles()->attach($attach->all());
        }
        $user->unsetRelation('roles');
    }

    // ───────────── Kéo về (pull) ─────────────

    /** Kéo người dùng từ bên kia (toàn bộ khi $since = null). @return array{received:int, applied:int, stale:int, skipped:int, errors:int} */
    public static function pull(?Carbon $since = null, ?callable $progress = null): array
    {
        $stats = ['received' => 0, 'applied' => 0, 'stale' => 0, 'skipped' => 0, 'errors' => 0];
        $cursor = null;
        do {
            $query = array_filter(['since' => $since?->toIso8601String(), 'cursor' => $cursor, 'limit' => 200]);
            $page = self::request('GET', '/api/user-sync/v1/users?'.http_build_query($query));
            foreach ($page['data'] ?? [] as $p) {
                $stats['received']++;
                $r = self::apply($p);
                $key = $r['status'] === 'error' ? 'errors' : $r['status'];
                $stats[$key] = ($stats[$key] ?? 0) + 1;
                if ($r['status'] === 'error') {
                    Log::warning('user-sync pull: lỗi ghi người dùng', $r);
                }
            }
            $cursor = $page['next_cursor'] ?? null;
            $progress && $progress($stats);
        } while ($cursor);

        return $stats;
    }

    // ───────────── HTTP + chữ ký ─────────────

    public static function sign(string $time, string $method, string $uri, string $body): string
    {
        return hash_hmac('sha256', $time."\n".strtoupper($method)."\n".$uri."\n".$body, (string) config('user_sync.secret'));
    }

    private static function request(string $method, string $uri, ?array $json = null): array
    {
        $body = $json === null ? '' : json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $time = (string) time();
        $http = Http::timeout((int) config('user_sync.timeout', 10))->acceptJson()->withHeaders([
            'X-Sync-Source' => (string) config('user_sync.source'),
            'X-Sync-Time' => $time,
            'X-Sync-Signature' => self::sign($time, $method, $uri, $body),
        ]);
        $url = config('user_sync.peer_url').$uri;
        $res = $method === 'GET' ? $http->get($url) : $http->withBody($body, 'application/json')->send($method, $url);
        if (! $res->successful()) {
            throw new \RuntimeException('HTTP '.$res->status().' từ '.$url.': '.Str::limit($res->body(), 300));
        }

        return (array) $res->json();
    }

    /** avatar_path của bên này -> địa chỉ đầy đủ để bên kia hiển thị. */
    private static function absoluteAvatar(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $base = rtrim((string) config('app.url'), '/');

        return str_starts_with($path, '/') ? $base.$path : $base.'/storage/'.ltrim($path, '/');
    }

    /** Địa chỉ ảnh nhận về -> avatar_path lưu ở đây (ảnh vốn của bên này thì đổi lại thành đường dẫn nội bộ). */
    private static function localAvatar(mixed $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || ! preg_match('#^https?://#i', $url) || strlen($url) > 255) {
            return null;
        }
        $own = rtrim((string) config('app.url'), '/').'/storage/';

        return str_starts_with($url, $own) ? substr($url, strlen($own)) : $url;
    }

    private static function time(mixed $v): ?Carbon
    {
        if (! is_string($v) || $v === '') {
            return null;
        }
        try {
            return Carbon::parse($v)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    private static function phone(mixed $v): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $v);

        return $digits !== '' ? Str::limit($digits, 20, '') : null;
    }

    /** Dùng cho API danh sách: mã hóa con trỏ (updated_at, id). */
    public static function encodeCursor(User $u): string
    {
        return rtrim(strtr(base64_encode($u->updated_at?->format('Y-m-d H:i:s').'|'.$u->id), '+/', '-_'), '=');
    }

    /** @return array{0:string,1:int}|null */
    public static function decodeCursor(?string $c): ?array
    {
        $raw = $c ? base64_decode(strtr($c, '-_', '+/'), true) : false;
        if (! $raw || ! str_contains($raw, '|')) {
            return null;
        }
        [$at, $id] = explode('|', $raw, 2);

        return [$at, (int) $id];
    }
}
