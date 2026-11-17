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
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION create_player_library() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                INSERT INTO libraries (player_id, created_at, updated_at)
                VALUES (NEW.user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER create_player_library_after_insert
            AFTER INSERT ON players
            FOR EACH ROW EXECUTE FUNCTION create_player_library();
            SQL);

        DB::table('libraries')->insertOrIgnoreUsing(
            ['player_id', 'created_at', 'updated_at'],
            DB::table('players')->selectRaw('user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP')
        );

        Schema::table('players', function (Blueprint $table) {
            $table->foreign('user_id', 'players_library_foreign')
                ->references('player_id')
                ->on('libraries')
                ->deferrable()
                ->initiallyImmediate(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropForeign('players_library_foreign');
        });

        DB::unprepared(<<<'SQL'
            DROP TRIGGER create_player_library_after_insert ON players;
            DROP FUNCTION create_player_library();
            SQL);
    }
};
