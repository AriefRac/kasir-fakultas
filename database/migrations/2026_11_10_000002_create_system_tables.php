<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan, permintaan perubahan markup, audit log, dan periode pencairan.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->json('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('setting_change_requests', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60);
            $table->json('old_value')->nullable();
            $table->json('new_value');
            $table->text('reason')->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('status', 20)->default('requested');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('auditable_type')->nullable();
            $table->string('auditable_id', 64)->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('payout_periods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->date('pay_date');
            $table->string('status', 20)->default('draft');
            $table->json('summary')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->text('rejection_note')->nullable();
            $table->boolean('has_conflict')->default(false);
            $table->timestamp('recalculated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_periods');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('setting_change_requests');
        Schema::dropIfExists('settings');
    }
};
