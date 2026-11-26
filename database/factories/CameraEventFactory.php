<?php

namespace Database\Factories;

use App\Models\CameraEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CameraEvent>
 */
class CameraEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $rawPayload = json_encode(['operator' => 'VerifyPush', 'info' => ['DeviceID' => '1028247']], JSON_THROW_ON_ERROR);

        return [
            'operator' => 'VerifyPush',
            'camera_device_id' => '1028247',
            'source_ip' => fake()->ipv4(),
            'payload_sha256' => hash('sha256', $rawPayload.fake()->uuid()),
            'raw_payload' => $rawPayload,
            'status' => 'recorded',
            'received_at' => now(),
        ];
    }
}
