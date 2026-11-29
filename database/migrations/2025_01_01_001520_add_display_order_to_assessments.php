<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * SỬA 29/11 (khách: "đề thi trắc nghiệm thêm nút lên xuống để admin chỉnh thứ tự hiển thị, tab đề thi trắc nghiệm
 * bên ngoài hiển thị theo thứ tự đó") — 0 = chưa xếp (đứng sau các đề đã xếp, theo mới nhất trước như cũ).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assessments') && ! Schema::hasColumn('assessments', 'display_order')) {
            Schema::table('assessments', function (Blueprint $table) {
                $table->unsignedInteger('display_order')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('assessments') && Schema::hasColumn('assessments', 'display_order')) {
            Schema::table('assessments', function (Blueprint $table) {
                $table->dropColumn('display_order');
            });
        }
    }
};
