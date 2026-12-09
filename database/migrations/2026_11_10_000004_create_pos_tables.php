<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * POS: checkout terkunci, transaksi LUNAS, item snapshot, pembayaran (PRD 6.4, PLAN D2–D3).
     */
    public function up(): void
    {
        Schema::create('pos_checkouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users');
            $table->json('items');
            $table->unsignedBigInteger('total');
            $table->string('status', 20)->default('open');
            $table->unsignedTinyInteger('open_flag')->nullable()->virtualAs("case when status = 'open' then 1 else null end");
            $table->text('cancel_reason')->nullable();
            $table->string('reference_number', 40)->nullable();
            $table->timestamp('locked_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'open_flag'], 'pos_checkouts_one_open_unique');
        });

        Schema::create('daily_sequences', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignUuid('pos_checkout_id')->unique()->constrained('pos_checkouts');
            $table->foreignId('cashier_id')->constrained('users');
            $table->unsignedBigInteger('total');
            $table->string('status', 30)->default('paid');
            $table->timestamp('paid_at')->index();
            $table->foreignId('payout_period_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('served_by_admin')->default(false);
            $table->boolean('self_supplied')->default(false);
            $table->timestamps();
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('placement_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('showcase_id')->constrained();
            $table->foreignId('owner_id')->constrained('showcase_owners');
            $table->string('product_name');
            $table->string('showcase_name');
            $table->boolean('is_cold')->default(false);
            $table->unsignedBigInteger('base_selling_price');
            $table->unsignedSmallInteger('commission_bp');
            $table->unsignedBigInteger('commission_unit');
            $table->unsignedBigInteger('supplier_net_unit');
            $table->unsignedBigInteger('cold_fee');
            $table->unsignedBigInteger('final_selling_price');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('showcase_fee')->nullable();
            $table->string('billing_mode', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('reference_number', 40)->index();
            $table->foreignId('confirmed_by')->constrained('users');
            $table->timestamp('confirmed_at')->index();
            $table->foreignId('duplicate_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recon_status', 20)->default('unreconciled');
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->text('recon_note')->nullable();
            $table->timestamps();
        });

        Schema::create('overpayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('buyer_contact')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->string('proof_path')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overpayments');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('daily_sequences');
        Schema::dropIfExists('pos_checkouts');
    }
};
