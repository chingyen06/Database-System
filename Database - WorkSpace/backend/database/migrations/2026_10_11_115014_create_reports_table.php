<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('player_id')->nullable();
            $table->unsignedBigInteger('merchant_member_id')->nullable();

            $table->foreign('player_id')
                ->references('user_id')
                ->on('players')
                ->restrictOnDelete();

            $table->foreign('merchant_member_id')
                ->references('user_id')
                ->on('merchant_members')
                ->restrictOnDelete();

            $table->timestamp('datetime')->useCurrent();
            $table->string('status', 50);
            $table->text('result')->nullable();
            $table->text('content');

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT reports_exactly_one_reporter_check
            CHECK(
                (player_id IS NOT NULL AND merchant_member_id IS NULL)
                OR
                (player_id IS NULL AND merchant_member_id IS NOT NULL)
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
