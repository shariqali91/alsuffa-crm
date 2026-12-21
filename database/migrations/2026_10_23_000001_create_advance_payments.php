<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Advance fees: money a family pays ahead of invoices. It is held as credit and used automatically to pay
 * that student's invoices (same currency, oldest advance first). Invoice payments made from credit have
 * method ADVANCE and point back to the advance they came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advance_payments', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('student_id')->constrained('users')->cascadeOnDelete();
            $t->integer('amount_cents');
            $t->integer('remaining_cents');
            $t->string('currency', 3);
            $t->string('method', 16); // how the cash arrived: BANK_TRANSFER, CASH, JAZZCASH, EASYPAISA
            $t->string('reference', 120)->nullable();
            $t->string('receipt_number', 30)->unique();
            $t->unsignedTinyInteger('months')->nullable(); // how many months it is meant to cover (information only)
            $t->string('note', 300)->nullable();
            $t->string('status', 10)->default('ACTIVE'); // ACTIVE | USED | REFUNDED
            $t->foreignUlid('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('paid_at');
            $t->dateTime('refunded_at')->nullable();
            $t->integer('refunded_cents')->default(0);
            $t->timestamp('created_at')->useCurrent();
            $t->index(['student_id', 'status']);
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->foreignUlid('advance_id')->nullable()->after('invoice_id')->constrained('advance_payments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $t) => $t->dropConstrainedForeignId('advance_id'));
        Schema::dropIfExists('advance_payments');
    }
};
