<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // Existing listings get 3 to 5 days until their owners change it
            $table->unsignedSmallInteger('ready_min_days')->default(3)->after('city');
            $table->unsignedSmallInteger('ready_max_days')->default(5)->after('ready_min_days');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->date('ready_from')->nullable()->after('note');
            $table->date('ready_to')->nullable()->after('ready_from');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn(['ready_min_days', 'ready_max_days']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['ready_from', 'ready_to']);
        });
    }
};