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
        Schema::table('cart_game', function (Blueprint $table) {
            $table->renameColumn('cart_id', 'player_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->renameColumn('item_no', 'id');
        });

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION create_player_cart() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                INSERT INTO carts (player_id, created_at, updated_at)
                VALUES (NEW.user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER create_player_cart_after_insert
            AFTER INSERT ON players
            FOR EACH ROW EXECUTE FUNCTION create_player_cart();
            SQL);

        DB::table('carts')->insertOrIgnoreUsing(
            ['player_id', 'created_at', 'updated_at'],
            DB::table('players')->selectRaw('user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP')
        );

        Schema::table('players', function (Blueprint $table) {
            $table->foreign('user_id', 'players_cart_foreign')
                ->references('player_id')
                ->on('carts')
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
            $table->dropForeign('players_cart_foreign');
        });

        DB::unprepared(<<<'SQL'
            DROP TRIGGER create_player_cart_after_insert ON players;
            DROP FUNCTION create_player_cart();
            SQL);

        Schema::table('cart_game', function (Blueprint $table) {
            $table->renameColumn('player_id', 'cart_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->renameColumn('id', 'item_no');
        });
    }
};
