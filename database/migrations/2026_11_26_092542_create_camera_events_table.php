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
        Schema::create('camera_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('operator', 40);
            $table->string('camera_device_id', 64)->nullable()->index();
            $table->string('source_ip', 45)->nullable();
            $table->char('payload_sha256', 64)->unique();
            $table->longText('raw_payload');
            $table->string('snapshot_path')->nullable();
            $table->string('status', 30)->index();
            $table->unsignedTinyInteger('verify_status')->nullable();
            $table->string('person_id', 64)->nullable();
            $table->string('person_name', 255)->nullable();
            $table->decimal('similarity', 5, 2)->nullable();
            $table->unsignedTinyInteger('object_type')->nullable();
            $table->string('device_created_at', 40)->nullable();
            $table->timestamp('received_at')->index();
            $table->timestamps();

            $table->index(['device_id', 'received_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('camera_events');
    }
};
