<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stok titipan: tanda terima, mutasi stok, opname (PRD 6.3).
     */
    public function up(): void
    {
        Schema::create('stock_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('received_by')->constrained('users');
            $table->timestamp('received_at');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('showcase_id')->constrained();
            $table->foreignId('counted_by')->constrained('users');
            $table->string('counter_role', 20);
            $table->string('status', 20)->default('submitted');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained()->cascadeOnDelete();
            $table->foreignId('placement_id')->constrained();
            $table->integer('system_qty');
            $table->integer('counted_qty');
            $table->integer('difference');
            $table->unsignedBigInteger('purchase_price_snapshot');
            $table->foreignId('payout_period_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained();
            $table->string('type', 30);
            $table->integer('qty');
            $table->date('expiry_date')->nullable();
            $table->nullableMorphs('reference');
            $table->text('note')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->string('status', 20)->default('verified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['placement_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_opname_lines');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('stock_receipts');
    }
};
