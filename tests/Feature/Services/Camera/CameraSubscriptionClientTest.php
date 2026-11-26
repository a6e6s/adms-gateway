<?php

use App\Models\Device;
use App\Services\Camera\CameraSubscriptionClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->device = Device::factory()->create([
        'camera_device_id' => '1028247',
        'camera_ip' => '192.168.100.100',
        'camera_username' => 'admin',
    ]);
});

it('posts the subscription to the camera with basic auth and the push paths', function () {
    Http::fake(['http://192.168.100.100:8080/action/Subscribe' => Http::response([
        'operator' => 'Subscribe',
        'code' => 200,
        'info' => ['Result' => 'ok'],
    ])]);

    app(CameraSubscriptionClient::class)->subscribe($this->device, 'secret', 'http://192.168.1.10:8000/');

    Http::assertSent(function (Request $request): bool {
        return $request->hasHeader('Authorization', 'Basic '.base64_encode('admin:secret'))
            && $request['operator'] === 'Subscribe'
            && $request['info']['DeviceID'] === '1028247'
            && $request['info']['SubscribeAddr'] === 'http://192.168.1.10:8000'
            && $request['info']['SubscribeUrl']['Verify'] === '/Subscribe/Verify'
            && $request['info']['ResumefromBreakpoint'] === 1;
    });
});

it('throws when the camera rejects the subscription', function () {
    Http::fake(['*' => Http::response([
        'operator' => 'Subscribe',
        'code' => 200,
        'info' => ['Result' => 'fail', 'Detail' => 'bad password'],
    ])]);

    app(CameraSubscriptionClient::class)->subscribe($this->device, 'wrong', 'http://192.168.1.10:8000');
})->throws(RuntimeException::class, 'bad password');
