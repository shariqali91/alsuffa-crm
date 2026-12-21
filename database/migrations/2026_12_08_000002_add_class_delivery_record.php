<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What actually happened in a class: did the teacher join (and when), how long the class ran,
 * and a note when it went differently from the plan. Student presence stays in `attendance`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $t) {
            $t->string('teacher_status', 12)->nullable()->after('status');      // PRESENT | LATE | ABSENT
            $t->dateTime('teacher_joined_at')->nullable()->after('teacher_status');
            $t->unsignedSmallInteger('teacher_minutes')->nullable()->after('teacher_joined_at');
            $t->unsignedSmallInteger('actual_minutes')->nullable()->after('duration_min'); // how long the class really ran
            $t->string('record_source', 8)->nullable()->after('actual_minutes');   // AUTO (Meet) | CRM (join button) | MANUAL
            $t->string('outcome_note', 500)->nullable()->after('cancel_reason');
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $t) {
            $t->dropColumn(['teacher_status', 'teacher_joined_at', 'teacher_minutes', 'actual_minutes', 'record_source', 'outcome_note']);
        });
    }
};
