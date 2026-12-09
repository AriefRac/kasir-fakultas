<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master data: supplier, produk, showcase, penempatan (PRD 6.2, PLAN §4).
     */
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 20);
            $table->string('identity_number', 50)->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->string('bank_name', 60);
            $table->string('account_number', 40);
            $table->string('account_holder');
            $table->timestamp('valid_from');
            $table->timestamp('valid_to')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('showcase_owners', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('name');
            $table->string('category', 30);
            $table->string('identity_or_unit_code', 50)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('showcases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 30);
            $table->string('location')->nullable();
            $table->foreignId('owner_id')->constrained('showcase_owners');
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedBigInteger('cold_fee')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->foreignId('supplier_id')->constrained();
            $table->unsignedBigInteger('base_selling_price');
            $table->string('category', 60)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('photo_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('showcase_id')->constrained();
            $table->unsignedBigInteger('cold_fee_override')->nullable();
            $table->unsignedBigInteger('showcase_fee')->nullable();
            $table->string('billing_mode', 20)->nullable();
            $table->integer('stock')->default(0);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedTinyInteger('active_flag')->nullable()->virtualAs("case when status = 'active' then 1 else null end");
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'showcase_id', 'active_flag'], 'placements_one_active_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('showcases');
        Schema::dropIfExists('showcase_owners');
        Schema::dropIfExists('supplier_bank_accounts');
        Schema::dropIfExists('suppliers');
    }
};
