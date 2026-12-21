<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Al-Suffa Islamic Academy — full data model (MySQL / MariaDB).
 * All timestamps are UTC. Money is stored in minor units (cents / paisa).
 * Enumerations are plain strings; allowed values live in app/Support/Enums.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Framework tables
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('user_id', 26)->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration');
        });

        // ── Users and profiles
        Schema::create('users', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('name')->nullable();
            $t->string('email')->unique();
            $t->string('password')->nullable();
            $t->string('google_id')->nullable()->unique();
            $t->string('role', 20)->default('STUDENT');
            $t->string('status', 20)->default('PENDING');
            $t->string('phone', 40)->nullable();
            $t->string('country', 80)->nullable();
            $t->string('timezone', 64)->default('Asia/Karachi');
            $t->string('locale', 5)->default('en');
            $t->string('rejection_note', 500)->nullable();
            $t->dateTime('approved_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->index(['role', 'status']);
        });

        Schema::create('uploads', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('filename', 200);
            $t->string('mime_type', 120);
            $t->unsignedInteger('size');
            $t->binary('data');
            $t->string('purpose', 20); // cv | receipt | logo
            $t->timestamp('created_at')->useCurrent();
        });
        // Files up to 4 MB need MEDIUMBLOB (BLOB is 64 KB).
        // MySQL/MariaDB only: SQLite (used by the test suite) has no BLOB size limit.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE uploads MODIFY data MEDIUMBLOB NOT NULL');
        }

        Schema::create('courses', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('name');
            $t->string('name_ur')->nullable();
            $t->string('slug')->unique();
            $t->string('kind', 30);
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('student_profiles', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->unsignedSmallInteger('age')->nullable();
            $t->string('gender', 10)->nullable();
            $t->string('guardian_name')->nullable();
            $t->string('guardian_email')->nullable();
            $t->string('guardian_phone', 40)->nullable();
            $t->string('guardian_relation', 60)->nullable();
            $t->string('current_level')->nullable();
            $t->foreignUlid('requested_course_id')->nullable()->constrained('courses')->nullOnDelete();
            $t->json('preferred_days')->nullable();
            $t->string('preferred_times')->nullable();
            $t->text('notes')->nullable();
            $t->foreignUlid('parent_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('family_code', 40)->nullable()->index();
            $t->unsignedTinyInteger('scholarship_percent')->default(0);
            $t->dateTime('guardian_consent_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('teacher_profiles', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->string('gender', 10)->nullable();
            $t->text('qualifications')->nullable();
            $t->string('ijazah')->nullable();
            $t->text('bio')->nullable();
            $t->json('course_ids')->nullable();
            $t->string('availability')->nullable();
            $t->foreignUlid('cv_upload_id')->nullable()->constrained('uploads')->nullOnDelete();
            $t->unsignedInteger('rate_cents_per_hour')->default(150000);
            $t->string('pay_type', 10)->default('HOURLY'); // HOURLY | MONTHLY
            $t->unsignedInteger('monthly_salary_cents')->default(0);
            $t->timestamp('created_at')->useCurrent();
        });

        // ── Courses and fees
        Schema::create('fee_plans', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('course_id')->constrained('courses')->cascadeOnDelete();
            $t->string('name');
            $t->string('billing_type', 12)->default('MONTHLY'); // MONTHLY | PER_CLASS
            $t->unsignedInteger('amount_cents');
            $t->string('currency', 3)->default('USD');
            $t->unsignedSmallInteger('classes_per_month')->default(12);
            $t->boolean('active')->default(true);
            $t->index(['course_id', 'currency']);
        });

        Schema::create('enrollments', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUlid('teacher_id')->constrained('users');
            $t->foreignUlid('course_id')->constrained('courses');
            $t->foreignUlid('fee_plan_id')->nullable()->constrained('fee_plans')->nullOnDelete();
            $t->string('status', 12)->default('ACTIVE')->index();
            $t->string('schedule')->nullable();
            $t->dateTime('start_date')->useCurrent();
            $t->timestamp('created_at')->useCurrent();
        });

        // ── Classes
        Schema::create('class_sessions', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('title');
            $t->foreignUlid('course_id')->constrained('courses');
            $t->foreignUlid('teacher_id')->constrained('users');
            $t->foreignUlid('enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $t->string('series_id', 26)->nullable()->index();
            $t->dateTime('start_at')->index();
            $t->unsignedSmallInteger('duration_min')->default(30);
            $t->string('status', 12)->default('SCHEDULED');
            $t->boolean('is_makeup')->default(false);
            $t->boolean('is_trial')->default(false);
            $t->string('makeup_for_id', 26)->nullable();
            $t->string('cancel_reason', 500)->nullable();
            $t->string('calendar_event_id')->nullable();
            $t->string('meet_link')->nullable();
            $t->string('meet_code', 20)->nullable();
            $t->string('recording_url', 1000)->nullable();
            $t->string('recording_file_id')->nullable();
            $t->string('transcript_url', 1000)->nullable();
            $t->longText('transcript_text')->nullable();
            $t->string('notes_url', 1000)->nullable();
            $t->longText('ai_summary')->nullable();
            $t->dateTime('artifacts_synced_at')->nullable();
            $t->timestamps();
            $t->index(['teacher_id', 'start_at']);
            $t->index(['status', 'start_at']);
        });

        Schema::create('session_students', function (Blueprint $t) {
            $t->foreignUlid('session_id')->constrained('class_sessions')->cascadeOnDelete();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->primary(['session_id', 'student_id']);
            $t->index('student_id');
        });

        Schema::create('schedule_changes', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('session_id')->constrained('class_sessions')->cascadeOnDelete();
            $t->string('type', 12); // RESCHEDULE | CANCEL | MAKEUP
            $t->string('reason', 500);
            $t->dateTime('from_start')->nullable();
            $t->dateTime('to_start')->nullable();
            $t->foreignUlid('by_id')->constrained('users');
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('attendance', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('session_id')->constrained('class_sessions')->cascadeOnDelete();
            $t->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('status', 16);
            $t->string('source', 8)->default('MANUAL');
            $t->dateTime('joined_at')->nullable();
            $t->dateTime('left_at')->nullable();
            $t->unsignedSmallInteger('minutes')->nullable();
            $t->string('note', 500)->nullable();
            $t->foreignUlid('marked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $t->unique(['session_id', 'user_id']);
            $t->index('user_id');
        });

        Schema::create('recording_consents', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUlid('session_id')->nullable()->constrained('class_sessions')->cascadeOnDelete();
            $t->string('version', 20);
            $t->string('on_behalf_of', 26)->nullable();
            $t->string('ip', 45)->nullable();
            $t->dateTime('accepted_at')->useCurrent();
            $t->index(['user_id', 'version']);
        });

        Schema::create('session_audits', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('session_id')->unique()->constrained('class_sessions')->cascadeOnDelete();
            $t->foreignUlid('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('flagged')->default(false)->index();
            $t->string('flag_reason', 500)->nullable();
            $t->unsignedTinyInteger('punctuality')->nullable();
            $t->unsignedTinyInteger('teaching_quality')->nullable();
            $t->unsignedTinyInteger('conduct')->nullable();
            $t->unsignedTinyInteger('engagement')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('reviewed_at')->nullable();
            $t->dateTime('teacher_notified_at')->nullable();
            $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        // ── Progress
        Schema::create('lesson_reports', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('session_id')->nullable()->constrained('class_sessions')->nullOnDelete();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUlid('teacher_id')->constrained('users');
            $t->foreignUlid('course_id')->constrained('courses');
            $t->dateTime('date')->useCurrent();
            $t->string('covered', 1000);
            $t->string('homework', 1000)->nullable();
            $t->unsignedTinyInteger('rating')->default(3);
            $t->string('surah', 80)->nullable();
            $t->unsignedSmallInteger('ayah_from')->nullable();
            $t->unsignedSmallInteger('ayah_to')->nullable();
            $t->unsignedTinyInteger('juz')->nullable();
            $t->float('pages_memorized')->nullable();
            $t->string('sabaq', 300)->nullable();
            $t->string('sabqi', 300)->nullable();
            $t->string('manzil', 300)->nullable();
            $t->string('lesson_title', 300)->nullable();
            $t->string('grade', 20)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['student_id', 'date']);
            $t->index(['teacher_id', 'date']);
        });

        // ── Finance
        Schema::create('invoices', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('number', 30)->unique();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('period', 7)->nullable();
            $t->string('status', 16)->default('UNPAID')->index();
            $t->string('currency', 3)->default('USD');
            $t->integer('subtotal_cents');
            $t->integer('discount_cents')->default(0);
            $t->integer('total_cents');
            $t->integer('paid_cents')->default(0);
            $t->dateTime('issued_at')->useCurrent();
            $t->dateTime('due_date')->index();
            $t->string('notes', 1000)->nullable();
            $t->dateTime('last_reminder_at')->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'period']);
            $t->index(['student_id', 'status']);
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $t->string('description', 300);
            $t->unsignedInteger('quantity')->default(1);
            $t->integer('unit_cents');
            $t->integer('amount_cents');
            $t->foreignUlid('enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $t->integer('amount_cents');
            $t->string('currency', 3)->default('USD');
            $t->string('method', 16);
            $t->string('status', 12)->default('PENDING')->index();
            $t->string('reference', 120)->nullable()->index();
            $t->string('receipt_number', 30)->unique();
            $t->foreignUlid('receipt_upload_id')->nullable()->constrained('uploads')->nullOnDelete();
            $t->foreignUlid('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('paid_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('payouts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('teacher_id')->constrained('users')->cascadeOnDelete();
            $t->string('period', 7);
            $t->unsignedInteger('classes_count');
            $t->unsignedInteger('minutes');
            $t->integer('amount_cents');
            $t->string('currency', 3)->default('PKR');
            $t->string('status', 8)->default('PENDING');
            $t->string('reference', 120)->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['teacher_id', 'period']);
        });

        // ── Communication
        Schema::create('notifications', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('type', 40);
            $t->string('title', 300);
            $t->string('body', 1000);
            $t->string('link', 300)->nullable();
            $t->dateTime('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('announcements', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('title');
            $t->text('body');
            $t->string('audience', 10)->default('ALL');
            $t->foreignUlid('author_id')->constrained('users');
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('sender_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUlid('recipient_id')->constrained('users')->cascadeOnDelete();
            $t->text('body');
            $t->dateTime('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['sender_id', 'recipient_id']);
            $t->index(['recipient_id', 'read_at']);
        });

        // ── System
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 60);
            $t->string('entity_type', 40)->nullable();
            $t->string('entity_id', 40)->nullable();
            $t->json('details')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->json('value');
            $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('rate_limits', function (Blueprint $t) {
            $t->string('key', 191)->primary();
            $t->unsignedInteger('count');
            $t->dateTime('window_start');
        });

        Schema::create('trial_requests', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUlid('course_id')->constrained('courses');
            $t->string('status', 16)->default('REQUESTED')->index();
            $t->boolean('prefer_female_teacher')->default(false);
            $t->foreignUlid('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUlid('session_id')->nullable()->unique()->constrained('class_sessions')->nullOnDelete();
            $t->string('level_found', 300)->nullable();
            $t->string('recommendation', 300)->nullable();
            $t->string('interest', 8)->nullable();
            $t->text('teacher_notes')->nullable();
            $t->string('outcome_note', 500)->nullable();
            $t->string('decided_by_id', 26)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->dateTime('scheduled_at')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->dateTime('decided_at')->nullable();
            $t->index(['teacher_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach ([
            'trial_requests', 'rate_limits', 'settings', 'activity_logs', 'messages', 'announcements', 'notifications',
            'payouts', 'payments', 'invoice_items', 'invoices', 'lesson_reports', 'session_audits', 'recording_consents',
            'attendance', 'schedule_changes', 'session_students', 'class_sessions', 'enrollments', 'fee_plans',
            'teacher_profiles', 'student_profiles', 'courses', 'uploads', 'users', 'cache_locks', 'cache', 'sessions',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
