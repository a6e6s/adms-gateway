<?php

namespace App\Services\Camera;

use App\Models\Device;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CameraSubscriptionClient
{
    private const TOPICS = ['Snap', 'VerifyWithSnap'];

    private const BEAT_INTERVAL_SECONDS = 30;

    /**
     * Asks the camera to push its events to this server. The password is used for this request only and is never stored.
     *
     * @throws RuntimeException when the camera cannot be reached or rejects the subscription
     */
    public function subscribe(Device $device, string $password, string $subscribeAddress): void
    {
        $baseAddress = rtrim($subscribeAddress, '/');

        try {
            $response = Http::withBasicAuth((string) $device->camera_username, $password)
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.camera.timeout_seconds', 5))
                ->post($this->endpoint($device), [
                    'operator' => 'Subscribe',
                    'info' => [
                        'DeviceID' => $device->camera_device_id,
                        'Num' => count(self::TOPICS),
                        'Topics' => self::TOPICS,
                        'SubscribeAddr' => $baseAddress,
                        'SubscribeUrl' => [
                            'Snap' => '/Subscribe/Snap',
                            'Verify' => '/Subscribe/Verify',
                            'HeartBeat' => '/Subscribe/heartbeat',
                        ],
                        'BeatInterval' => self::BEAT_INTERVAL_SECONDS,
                        'Auth' => 'none',
                        'ResumefromBreakpoint' => 1,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The camera could not be reached: '.$exception->getMessage(), previous: $exception);
        }

        $result = $response->json('info.Result');
        if ($response->json('code') !== 200 || $result !== 'ok') {
            $detail = $response->json('info.Detail');

            throw new RuntimeException('The camera rejected the subscription'.(is_string($detail) && $detail !== '' ? ': '.$detail : '.'));
        }
    }

    private function endpoint(Device $device): string
    {
        return sprintf(
            'http://%s:%d/action/Subscribe',
            $device->camera_ip,
            (int) config('services.camera.http_port', 8080),
        );
    }
}
