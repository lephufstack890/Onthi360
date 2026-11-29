<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * SỬA 29/11 (khách: "thêm field lớp để chọn khi tạo đề và sửa đề, có thể chọn hoặc không") — lớp 6..12 của đề
 * (không bắt buộc), dùng cho ô lọc "Lớp" ở tab Đề thi trắc nghiệm trang Luyện tập.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assessments') && ! Schema::hasColumn('assessments', 'grade_level')) {
            Schema::table('assessments', function (Blueprint $table) {
                $table->unsignedTinyInteger('grade_level')->nullable()->after('exam_level');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('assessments') && Schema::hasColumn('assessments', 'grade_level')) {
            Schema::table('assessments', function (Blueprint $table) {
                $table->dropColumn('grade_level');
            });
        }
    }
};
