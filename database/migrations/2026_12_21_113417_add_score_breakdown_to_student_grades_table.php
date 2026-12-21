<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_grades', function (Blueprint $table) {
            $table->decimal('assignment_score', 5, 2)->nullable()->after('course_record_id');
            $table->decimal('project_score', 5, 2)->nullable()->after('assignment_score');
            $table->decimal('mid_exam_score', 5, 2)->nullable()->after('project_score');
            $table->decimal('final_exam_score', 5, 2)->nullable()->after('mid_exam_score');
        });
    }

    public function down(): void
    {
        Schema::table('student_grades', function (Blueprint $table) {
            $table->dropColumn([
                'assignment_score',
                'project_score',
                'mid_exam_score',
                'final_exam_score',
            ]);
        });
    }
};
