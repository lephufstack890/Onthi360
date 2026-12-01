<?php

namespace App\Http\Middleware;

use App\Services\UserSync\UserSync;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API đồng bộ người dùng: chỉ nhận yêu cầu ký đúng bằng USER_SYNC_SECRET, trong vòng 5 phút. */
class VerifyUserSyncSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! UserSync::enabled()) {
            return response()->json(['message' => 'Đồng bộ người dùng chưa được cấu hình.'], 503);
        }
        $time = (string) $request->header('X-Sync-Time');
        $sig = (string) $request->header('X-Sync-Signature');
        if (! ctype_digit($time) || abs(time() - (int) $time) > (int) config('user_sync.max_skew', 300)) {
            return response()->json(['message' => 'Yêu cầu hết hạn hoặc lệch giờ máy chủ.'], 401);
        }
        $expected = UserSync::sign($time, $request->method(), $request->getRequestUri(), (string) $request->getContent());
        if ($sig === '' || ! hash_equals($expected, $sig)) {
            return response()->json(['message' => 'Sai chữ ký.'], 401);
        }

        return $next($request);
    }
}
