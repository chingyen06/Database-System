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
        Schema::create('admin_operate_record', function (Blueprint $table) {
            $table->unsignedBigInteger('admin_id');

            $table->foreign('admin_id')
                ->references('user_id')
                ->on('admins')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('operate_record_id');

            $table->foreign('operate_record_id')
                ->references('id')
                ->on('operate_records')
                ->cascadeOnDelete();

            $table->timestamp('viewed_at')->nullable();
            $table->primary(['admin_id', 'operate_record_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_operate_record');
    }
};
