<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('idempotency_key')->unique(); // the same event can never be recorded twice
            $table->string('type', 40);
            $table->foreignUuid('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('description');
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->string('account', 40);
            $table->foreignUuid('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->bigInteger('amount');                  // kobo, positive or negative
            $table->string('currency', 3)->default('NGN');
            $table->timestamps();

            $table->index(['account', 'user_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('commission_kobo')->nullable();
            $table->unsignedBigInteger('seller_earning_kobo')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->string('completion_type', 10)->nullable(); // buyer or auto
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('refund_ledger_position', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('refund_ledger_position');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['commission_kobo', 'seller_earning_kobo', 'released_at', 'completion_type']);
        });

        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
    }
};