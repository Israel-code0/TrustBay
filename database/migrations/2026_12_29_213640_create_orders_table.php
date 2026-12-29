<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_number')->unique();

            // The order survives even if the seller deletes the listing
            $table->foreignUuid('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('seller_id')->constrained('users')->restrictOnDelete();

            // Snapshot of what was bought, so later edits don't change old orders
            $table->string('listing_title');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('total', 14, 2);
            $table->string('currency', 3)->default('NGN');

            $table->string('delivery_method');           // pickup or delivery
            $table->string('recipient_name');
            $table->string('phone', 30);
            $table->string('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->text('note')->nullable();

            $table->string('status')->default('pending');
            $table->string('cancelled_by')->nullable();  // buyer or seller
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'created_at']);
            $table->index(['seller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};