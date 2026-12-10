<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Klaim TANPA_DANA dan rekonsiliasi QRIS (PRD 6.7, PLAN D4). Refund dihapus di PRD v2.0.
     * Mutasi berasal dari impor CSV GoPay Merchant (`recon_imports`) atau input manual Admin (design §7.3).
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

        Schema::create('recon_imports', function (Blueprint $table) {
            $table->id();
            $table->string('original_name');
            $table->string('file_path');
            $table->json('mapping');
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_new')->default(0);
            $table->unsignedInteger('rows_duplicate')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);
            $table->json('skip_reasons')->nullable();
            $table->unsignedInteger('matched_count')->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('unidentified_count')->default(0);
            $table->foreignId('imported_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('bank_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recon_import_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 10)->default('manual');
            $table->string('row_hash', 64)->nullable()->unique();
            $table->date('date')->index();
            $table->timestamp('occurred_at')->nullable();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('mdr_fee')->nullable();
            $table->string('merchant_ref', 64)->nullable();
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
        Schema::dropIfExists('recon_imports');
        Schema::dropIfExists('reconciliation_days');
        Schema::dropIfExists('unfunded_claims');
    }
};
