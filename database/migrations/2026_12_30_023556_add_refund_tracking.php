<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('refund_reference')->nullable()->unique()->after('refund_status');
            $table->string('refund_paystack_id')->nullable()->after('refund_reference');
            $table->timestamp('refund_expected_at')->nullable()->after('refund_requested_at');
            $table->timestamp('refund_updated_at')->nullable()->after('refund_expected_at');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['refund_reference', 'refund_paystack_id', 'refund_expected_at', 'refund_updated_at']);
        });
    }
};