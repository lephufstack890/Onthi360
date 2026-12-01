<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Đồng bộ người dùng với math-web (Toán Ôn Thi 360): mã chung sync_uid + hàng đợi gửi đi. Xem docs/USER-SYNC.md. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('sync_uid')->nullable()->unique()->after('id');
        });

        // Cấp mã cho tài khoản sẵn có; tài khoản thiếu updated_at lấy created_at (API danh sách xếp theo updated_at).
        DB::table('users')->whereNull('updated_at')->update(['updated_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
        DB::table('users')->whereNull('sync_uid')->orderBy('id')->select('id')->chunkById(500, function ($rows) {
            foreach ($rows as $r) {
                DB::table('users')->where('id', $r->id)->update(['sync_uid' => (string) Str::uuid()]);
            }
        });

        Schema::create('user_sync_outbox', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->uuid('sync_uid')->nullable();
            $table->string('email')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('available_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sync_outbox');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['sync_uid']);
            $table->dropColumn('sync_uid');
        });
    }
};
