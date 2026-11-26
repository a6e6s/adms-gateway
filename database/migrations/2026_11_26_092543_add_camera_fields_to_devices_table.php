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
        Schema::table('devices', function (Blueprint $table): void {
            $table->string('camera_device_id', 64)->nullable()->unique();
            $table->string('camera_ip', 45)->nullable();
            $table->string('camera_username', 64)->nullable();
            $table->string('camera_attendance_status', 2)->nullable();
            $table->unsignedSmallInteger('camera_retention_days')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropUnique(['camera_device_id']);
            $table->dropColumn(['camera_device_id', 'camera_ip', 'camera_username', 'camera_attendance_status', 'camera_retention_days']);
        });
    }
};
