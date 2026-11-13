<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pencairan Jumat: penyesuaian, payout per penerima, rincian, koreksi rekening (PRD 6.8).
     */
    public function up(): void
    {
        Schema::create('payout_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained();
            $table->bigInteger('amount');
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_period_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_type', 20);
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->unsignedBigInteger('gross')->default(0);
            $table->unsignedBigInteger('deductions')->default(0);
            $table->bigInteger('adjustments')->default(0);
            $table->bigInteger('carried_in')->default(0);
            $table->bigInteger('net')->default(0);
            $table->unsignedBigInteger('payable')->default(0);
            $table->bigInteger('carried_out')->default(0);
            $table->string('bank_name', 60)->nullable();
            $table->string('account_number', 40)->nullable();
            $table->string('account_holder')->nullable();
            $table->boolean('bank_changed')->default(false);
            $table->unsignedBigInteger('transfer_fee')->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->string('proof_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['payout_period_id', 'recipient_type', 'supplier_id'], 'payouts_recipient_unique');
        });

        Schema::create('payout_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30);
            $table->nullableMorphs('reference');
            $table->bigInteger('amount');
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('bank_account_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained()->cascadeOnDelete();
            $table->string('bank_name', 60);
            $table->string('account_number', 40);
            $table->string('account_holder');
            $table->text('reason');
            $table->foreignId('requested_by')->constrained('users');
            $table->string('status', 20)->default('requested');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_account_corrections');
        Schema::dropIfExists('payout_lines');
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('payout_adjustments');
    }
};
