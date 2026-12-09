<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Klaim TANPA_DANA dan rekonsiliasi QRIS (PRD 6.7, PLAN D4). Refund dihapus di PRD v2.0.
     */
    public function up(): void
    {
        Schema::create('unfunded_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained();
            $table->unsignedBigInteger('amount');
            $table->text('reason');
            $table->foreignId('proposed_by')->constrained('users');
            $table->string('status', 20)->default('proposed');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('payout_period_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reconciliation_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedBigInteger('merchant_total')->nullable();
            $table->unsignedBigInteger('system_total')->default(0);
            $table->string('status', 20)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('bank_mutations', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->timestamp('occurred_at')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('reference_number', 40)->nullable();
            $table->json('raw_data')->nullable();
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->foreignId('audit_log_id')->nullable()->constrained('audit_logs')->nullOnDelete();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_mutations');
        Schema::dropIfExists('reconciliation_days');
        Schema::dropIfExists('unfunded_claims');
    }
};
