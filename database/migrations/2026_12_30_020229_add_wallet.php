<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('paystack')->after('status');
            $table->string('refund_method', 20)->nullable()->after('payment_method'); // wallet or card
            $table->timestamp('refunded_at')->nullable()->after('refund_method');
        });

        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);                 // refund_credit, purchase_debit
            $table->bigInteger('amount');               // kobo: positive adds, negative spends
            $table->string('currency', 3)->default('NGN');
            $table->foreignUuid('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('idempotency_key')->unique(); // stops the same event being recorded twice
            $table->timestamps();

            $table->index(['user_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_entries');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'refund_method', 'refunded_at']);
        });
    }
};