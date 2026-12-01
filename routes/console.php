<?php

use App\Models\Question;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:fix-mcq-correct-option-letters {--dry-run}', function () {
    $letterToIndex = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3];
    $dryRun = (bool) $this->option('dry-run');

    $fixedCount = 0;
    $skippedUnrecognized = 0;

    Question::where('type', 'mcq')->chunkById(200, function ($questions) use (&$fixedCount, &$skippedUnrecognized, $letterToIndex, $dryRun) {
        foreach ($questions as $question) {
            $config = $question->grading_config ?? [];
            $correctOptions = $config['correct_options'] ?? [];

            if ($correctOptions === [] || is_numeric($correctOptions[0] ?? null)) {
                continue;
            }

            $letter = strtoupper((string) $correctOptions[0]);

            if (! isset($letterToIndex[$letter])) {
                $this->warn("Câu #{$question->id}: correct_options=\"{$correctOptions[0]}\" không nhận diện được (không phải A/B/C/D) — bỏ qua, cần xem tay.");
                $skippedUnrecognized++;
                continue;
            }

            $this->line("Câu #{$question->id} \"{$question->title}\": \"{$letter}\" -> {$letterToIndex[$letter]}");

            if (! $dryRun) {
                $config['correct_options'] = [$letterToIndex[$letter]];
                $question->update(['grading_config' => $config]);
            }

            $fixedCount++;
        }
    });

    $this->info(($dryRun ? '[DRY RUN] Sẽ sửa' : 'Đã sửa')." {$fixedCount} câu Trắc nghiệm.");
    if ($skippedUnrecognized > 0) {
        $this->warn("{$skippedUnrecognized} câu không nhận diện được định dạng — cần Admin xem tay.");
    }
})->purpose('Vá dữ liệu correct_options dạng chữ cái (A/B/C/D) về đúng chỉ số (0-3) cho câu Trắc nghiệm giáo viên tự tạo tay');

// SỬA 20/10 — quyền tài liệu quá hạn -> status "expired" (App\Console\Commands\AccessExpire). Chặn đọc đã có sẵn ở mọi
// cửa mở tài liệu (so expires_at mỗi lần mở), lịch này chỉ chốt trạng thái cho đúng. Cần cron: * * * * * php artisan schedule:run
\Illuminate\Support\Facades\Schedule::command('access:expire')->hourly()->withoutOverlapping();

// SỬA 4/11 — Chocon Desktop: máy của con mất kết nối quá 15 phút mà không tắt máy / ngủ bình thường → báo phụ huynh
// (App\Services\Chocon\DeviceService::notifyOfflineDevices). Cần cron: * * * * * php artisan schedule:run
Artisan::command('chocon:check-offline', function () {
    $count = app(\App\Services\Chocon\DeviceService::class)->notifyOfflineDevices();
    $this->info("Đã báo {$count} máy mất kết nối.");
})->purpose('Báo phụ huynh khi máy tính của con mất kết nối bất thường');
\Illuminate\Support\Facades\Schedule::command('chocon:check-offline')->everyFiveMinutes()->withoutOverlapping();

// SỬA 7/11 (khách: "bước tiến trình hẹn giờ phút, tới giờ dạy thì mở ra") — mỗi phút mở các bước "Tiến trình dạy học" đã tới giờ
// hẹn + báo học sinh (App\Services\Teacher\ClassSpaceService::syncAllScheduledUnlocks). Trang lớp cũng tự mở khi có người vào.
// Cần cron: * * * * * php artisan schedule:run
Artisan::command('class-steps:unlock', function () {
    $n = app(\App\Services\Teacher\ClassSpaceService::class)->syncAllScheduledUnlocks();
    $this->info("Đã mở bước tới giờ hẹn ở {$n} lớp.");
})->purpose('Mở khoá các bước tiến trình dạy học tới giờ hẹn');
\Illuminate\Support\Facades\Schedule::command('class-steps:unlock')->everyMinute()->withoutOverlapping();

/*
| SỬA 1/12 — Đồng bộ người dùng với math-web (docs/USER-SYNC.md).
|  users:sync-push           gửi các thay đổi còn chờ (thường đã gửi ngay sau mỗi thao tác; lịch này chỉ gửi lại khi lỗi mạng).
|  users:sync-push --all     xếp TOÀN BỘ người dùng vào hàng đợi rồi gửi (lần ghép đầu tiên).
|  users:sync-pull           kéo thay đổi từ lần kéo trước; --all = kéo toàn bộ danh sách người dùng của bên kia.
*/
Artisan::command('users:sync-push {--all : Gửi lại toàn bộ người dùng}', function () {
    if (! \App\Services\UserSync\UserSync::enabled()) {
        $this->error('Chưa cấu hình USER_SYNC_PEER_URL / USER_SYNC_SECRET.');

        return 1;
    }
    if ($this->option('all')) {
        $this->info('Đã xếp '.\App\Services\UserSync\UserSync::queueAll().' người dùng vào hàng đợi.');
    }
    $total = ['sent' => 0, 'failed' => 0];
    do {
        $r = \App\Services\UserSync\UserSync::push(500);
        $total['sent'] += $r['sent'];
        $total['failed'] += $r['failed'];
    } while ($this->option('all') && $r['sent'] > 0 && $r['failed'] === 0);
    $left = \App\Models\UserSyncOutbox::query()->count();
    $this->info("Đã gửi {$total['sent']}, lỗi {$total['failed']}, còn chờ {$left}.");
    if ($total['failed'] > 0) {
        $last = \App\Models\UserSyncOutbox::query()->whereNotNull('last_error')->latest('updated_at')->value('last_error');
        $this->warn('Lỗi gần nhất: '.$last);
    }

    return 0;
})->purpose('Gửi thay đổi người dùng sang math-web');

Artisan::command('users:sync-pull {--all : Kéo toàn bộ danh sách người dùng}', function () {
    if (! \App\Services\UserSync\UserSync::enabled()) {
        $this->error('Chưa cấu hình USER_SYNC_PEER_URL / USER_SYNC_SECRET.');

        return 1;
    }
    $key = 'user-sync.last-pull';
    $last = $this->option('all') ? null : \Illuminate\Support\Facades\Cache::get($key);
    $startedAt = now();
    // Lùi 2 phút so với lần trước để không lọt thay đổi ghi đúng lúc đang kéo.
    $since = $last ? \Illuminate\Support\Carbon::parse($last)->subMinutes(2) : null;
    $s = \App\Services\UserSync\UserSync::pull($since);
    \Illuminate\Support\Facades\Cache::forever($key, $startedAt->toIso8601String());
    $this->info("Nhận {$s['received']}: ghi {$s['applied']}, bỏ qua vì bản ở đây mới hơn {$s['stale']}, bỏ qua {$s['skipped']}, lỗi {$s['errors']}.");

    return 0;
})->purpose('Kéo danh sách người dùng từ math-web');

\Illuminate\Support\Facades\Schedule::command('users:sync-push')->everyMinute()->withoutOverlapping()->when(fn () => \App\Services\UserSync\UserSync::enabled());
\Illuminate\Support\Facades\Schedule::command('users:sync-pull')->everyTenMinutes()->withoutOverlapping()->when(fn () => \App\Services\UserSync\UserSync::enabled());
