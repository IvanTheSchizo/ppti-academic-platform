<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Non-destructively link students and course_records directly to batches while
     * keeping class_groups and nullable class_id intact for safe rollback.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('batch_id')
                ->nullable()
                ->after('name')
                ->constrained('batches')
                ->restrictOnDelete();
        });

        Schema::table('course_records', function (Blueprint $table) {
            $table->foreignId('batch_id')
                ->nullable()
                ->after('period_id')
                ->constrained('batches')
                ->restrictOnDelete();
        });

        DB::statement('UPDATE students SET batch_id = (SELECT batch_id FROM class_groups WHERE class_groups.id = students.class_id) WHERE class_id IS NOT NULL AND batch_id IS NULL');
        DB::statement('UPDATE course_records SET batch_id = (SELECT batch_id FROM class_groups WHERE class_groups.id = course_records.class_id) WHERE class_id IS NOT NULL AND batch_id IS NULL');

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->change();
        });

        Schema::table('course_records', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
        });
    }
};
