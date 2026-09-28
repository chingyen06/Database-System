<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('display_name', 100);
            $table->text('avatar')->nullable();
            $table->text('bio')->nullable();
            $table->string('region', 100)->nullable();
            $table->json('privacy_settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);

            $table->dropColumn([
                'user_id',
                'display_name',
                'avatar',
                'bio',
                'region',
                'privacy_settings',
            ]);
        });
    }
};
