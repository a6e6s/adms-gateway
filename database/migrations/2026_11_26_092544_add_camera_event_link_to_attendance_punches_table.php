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
        Schema::table('attendance_punches', function (Blueprint $table): void {
            $table->foreignId('attendance_upload_id')->nullable()->change();
            $table->foreignId('camera_event_id')->nullable()->after('attendance_upload_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_punches', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('camera_event_id');
            $table->foreignId('attendance_upload_id')->nullable(false)->change();
        });
    }
};
