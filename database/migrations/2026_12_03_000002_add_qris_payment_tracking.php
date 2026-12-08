<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_status')->nullable()->default('paid')->index();
            $table->string('gateway_ref')->nullable()->unique();
            $table->text('qris_payload')->nullable();
            $table->timestamp('qris_expires_at')->nullable();
        });

        DB::table('transactions')->where('status', 'hold')->update(['payment_status' => null]);

        Schema::create('payment_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('source');
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['transaction_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_logs');

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['gateway_ref']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_status', 'gateway_ref', 'qris_payload', 'qris_expires_at']);
        });
    }
};
