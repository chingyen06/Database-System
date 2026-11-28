<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('merchant_members', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('merchant_id');

            $table->foreign('merchant_id')
                ->references('id')
                ->on('merchants')
                ->cascadeOnDelete();

            $table->unique(['user_id', 'merchant_id']);

            $table->string('name');
            $table->timestamp('join_date');
            $table->string('level', 50);

            $table->timestamps();
        });

        Schema::table('merchants', function (Blueprint $table) {
            $table->foreign(['manager_id', 'id'], 'merchants_manager_member_foreign')
                ->references(['user_id', 'merchant_id'])
                ->on('merchant_members')
                ->deferrable()
                ->initiallyImmediate(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropForeign('merchants_manager_member_foreign');
        });

        Schema::dropIfExists('merchant_members');
    }
};
