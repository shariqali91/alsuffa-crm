<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A student's monthly report is shown to the family only after an admin approves it. One row per student per month. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_approvals', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('period', 7); // YYYY-MM
            $t->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->useCurrent();
            $t->unique(['student_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_approvals');
    }
};
