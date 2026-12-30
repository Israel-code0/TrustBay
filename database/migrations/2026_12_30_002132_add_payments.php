<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('ready_min_days')->default(0)->after('ready_to');
            $table->unsignedSmallInteger('ready_max_days')->default(0)->after('ready_min_days');
            $table->timestamp('paid_at')->nullable()->after('cancelled_by');
            $table->timestamp('payment_expires_at')->nullable()->after('paid_at');
        });

        // Orders made before online payment count as already accepted
        DB::table('orders')->whereNull('paid_at')->update(['paid_at' => DB::raw('created_at')]);

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('amount');            // in kobo
            $table->string('currency', 3);
            $table->string('status')->default('initiated');  // initiated, success, failed, flagged
            $table->string('channel')->nullable();
            $table->string('paystack_transaction_id')->nullable();
            $table->string('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('refund_status')->nullable();     // pending, failed
            $table->timestamp('refund_requested_at')->nullable();
            $table->string('refund_note')->nullable();
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['ready_min_days', 'ready_max_days', 'paid_at', 'payment_expires_at']);
        });
    }
};