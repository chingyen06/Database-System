<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reporters', function (Blueprint $table) {
            $table->id();

            $table->foreignId('player_id')->nullable()->unique()
                ->constrained('players', 'user_id')
                ->restrictOnDelete();

            $table->foreignId('merchant_member_id')->nullable()->unique()
                ->constrained('merchant_members', 'user_id')
                ->restrictOnDelete();

            $table->timestamps();
        });

        DB::statement('
            ALTER TABLE reporters
            ADD CONSTRAINT reporters_source_check
            CHECK ((player_id IS NOT NULL) <> (merchant_member_id IS NOT NULL))
        ');

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->index()->constrained('reporters')->restrictOnDelete();
            $table->timestamp('datetime')->useCurrent();
            $table->string('status', 50);
            $table->text('result')->nullable();
            $table->text('content');

            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('reporters');
    }
};
