<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserSync\UserSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * API đồng bộ người dùng giữa hai hệ thống (ký HMAC, xem VerifyUserSyncSignature).
 *  GET  /api/user-sync/v1/users?since=ISO8601&cursor=...&limit=200 — danh sách người dùng (kể cả đã xóa), xếp theo updated_at.
 *  POST /api/user-sync/v1/users  {"users":[{...}, ...]} — nhận tối đa 100 người dùng đã đổi ở bên kia.
 */
class UserSyncController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $limit = max(1, min(500, $request->integer('limit', 200)));
        $since = null;
        if ($request->filled('since')) {
            try {
                $since = Carbon::parse((string) $request->input('since'))->setTimezone(config('app.timezone'));
            } catch (\Throwable) {
                return response()->json(['message' => 'Tham số since không hợp lệ.'], 422);
            }
        }
        $cursor = UserSync::decodeCursor($request->input('cursor'));

        $users = User::withTrashed()->with('roles')
            ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
            ->when($cursor, fn ($q) => $q->where(fn ($w) => $w->where('updated_at', '>', $cursor[0])
                ->orWhere(fn ($x) => $x->where('updated_at', $cursor[0])->where('id', '>', $cursor[1]))))
            ->orderBy('updated_at')->orderBy('id')->limit($limit + 1)->get();

        $more = $users->count() > $limit;
        $users = $users->take($limit);

        return response()->json([
            'data' => $users->map(fn (User $u) => UserSync::snapshot($u))->values(),
            'next_cursor' => $more ? UserSync::encodeCursor($users->last()) : null,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['users' => ['required', 'array', 'max:100'], 'users.*' => ['array']]);

        return response()->json(['results' => collect($data['users'])->map(fn (array $p) => UserSync::apply($p))->values()]);
    }
}
