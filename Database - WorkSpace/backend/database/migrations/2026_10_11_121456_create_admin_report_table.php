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
        Schema::create('admin_report', function (Blueprint $table) {
            $table->unsignedBigInteger('admin_id');

            $table->foreign('admin_id')
                ->references('user_id')
                ->on('admins')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('report_id')->index();

            $table->foreign('report_id')
                ->references('id')
                ->on('reports')
                ->cascadeOnDelete();

            $table->primary(['admin_id', 'report_id']);
        });

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION ensure_report_has_handler() RETURNS trigger
            LANGUAGE plpgsql
            SET search_path FROM CURRENT
            AS $$
            DECLARE
                affected_report_id bigint;
            BEGIN
                IF TG_TABLE_NAME = 'reports' THEN
                    affected_report_id := NEW.id;
                ELSE
                    affected_report_id := OLD.report_id;

                    -- Serialize concurrent removals of handlers for the same report.
                    UPDATE reports SET id = id WHERE id = affected_report_id;
                END IF;

                IF EXISTS (
                    SELECT 1 FROM reports
                    WHERE id = affected_report_id
                      AND NOT EXISTS (
                          SELECT 1 FROM admin_report WHERE report_id = affected_report_id
                      )
                ) THEN
                    RAISE EXCEPTION USING
                        ERRCODE = '23514',
                        CONSTRAINT = 'reports_require_handler',
                        MESSAGE = format('Report %s requires at least one handler', affected_report_id);
                END IF;

                RETURN NULL;
            END;
            $$;

            CREATE CONSTRAINT TRIGGER reports_require_handler
            AFTER INSERT ON reports
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW EXECUTE FUNCTION ensure_report_has_handler();

            CREATE CONSTRAINT TRIGGER admin_report_preserve_handler
            AFTER DELETE OR UPDATE OF report_id ON admin_report
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW EXECUTE FUNCTION ensure_report_has_handler();
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS reports_require_handler ON reports');
        Schema::dropIfExists('admin_report');
        DB::statement('DROP FUNCTION IF EXISTS ensure_report_has_handler()');
    }
};
