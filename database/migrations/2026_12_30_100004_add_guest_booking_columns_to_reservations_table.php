<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('tracking_token', 64)->nullable()->unique()->after('code');
            $table->string('customer_name', 120)->nullable()->after('user_id');
            $table->string('customer_email', 150)->nullable()->after('customer_name');
            $table->string('customer_phone', 30)->nullable()->after('customer_email');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique(['tracking_token']);
            $table->dropColumn([
                'tracking_token',
                'customer_name',
                'customer_email',
                'customer_phone',
            ]);
        });
    }
};
