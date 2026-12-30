<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['reservation_id']);
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->unsignedBigInteger('reservation_id')->nullable()->change();
            $table->string('source', 20)->default('reservation')->after('reservation_id');
            $table->string('author_name', 120)->nullable()->after('source');
            $table->string('author_email', 150)->nullable()->after('author_name');
            $table->text('criticism')->nullable()->after('comment');
            $table->text('suggestion')->nullable()->after('criticism');
            $table->boolean('is_dummy')->default(false)->after('is_published');
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reservation_id')->references('id')->on('reservations')->cascadeOnDelete();
            $table->index(['is_published', 'is_dummy', 'source'], 'testimonials_pub_dummy_source_idx');
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropIndex('testimonials_pub_dummy_source_idx');
            $table->dropColumn([
                'source',
                'author_name',
                'author_email',
                'criticism',
                'suggestion',
                'is_dummy',
            ]);
        });
    }
};
