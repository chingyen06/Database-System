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
        Schema::create('admin_report', function (Blueprint $table) {
            $table->unsignedBigInteger('admin_id');

            $table->foreign('admin_id')
                ->references('user_id')
                ->on('admins')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('report_id');

            $table->foreign('report_id')
                ->references('id')
                ->on('reports')
                ->cascadeOnDelete();

            $table->primary(['admin_id', 'report_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_report');
    }
};
