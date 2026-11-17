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

            $table->string('reporter_role', 30);
            $table->timestamp('datetime')->useCurrent();
            $table->string('status', 50);
            $table->text('result')->nullable();
            $table->text('content');

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT reports_reporter_role_check
            CHECK (
                (
                    reporter_role = 'player'
                    AND player_id IS NOT NULL
                    AND merchant_member_id IS NULL
                )
                OR
                (
                    reporter_role = 'merchant_member'
                    AND merchant_member_id IS NOT NULL
                    AND player_id IS NULL
                )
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
