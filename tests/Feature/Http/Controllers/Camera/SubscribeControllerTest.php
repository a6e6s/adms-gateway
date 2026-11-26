<?php

use App\Models\AttendancePunch;
use App\Models\CameraEvent;
use App\Models\Company;
use App\Models\Device;
use App\Models\DeviceEmployee;
use App\Models\User;
use App\Services\Camera\CameraSnapshotStorage;
use Illuminate\Support\Facades\Storage;

function cameraVerifyBody(array $info = []): string
{
    return json_encode([
        'operator' => 'VerifyPush',
        'info' => array_merge([
            'DeviceID' => '1028247',
            'PersonID' => 7,
            'Name' => 'Ahmed Elmahdy',
            'VerifyStatus' => 1,
            'Similarity1' => 96.5,
            'CreateTime' => '2026-11-26T09:18:49',
        ], $info),
    ], JSON_THROW_ON_ERROR);
}

it('acknowledges a heartbeat and refreshes the camera device last seen details', function () {
    $device = Device::factory()->create(['camera_device_id' => '1028247']);

    $response = $this->postJson('/Subscribe/heartbeat', [
        'operator' => 'HeartBeat',
        'info' => ['DeviceID' => '1028247', 'Ip' => '192.168.100.100'],
    ]);

    $response->assertOk()->assertJson(['code' => 200, 'desc' => 'OK']);
    expect($device->fresh()->last_seen_at)->not->toBeNull();
    $this->assertDatabaseCount('camera_events', 0);
    $this->assertDatabaseCount('discovered_devices', 0);
});

it('lists an unregistered camera as a discovered device from its heartbeat', function () {
    $this->postJson('/Subscribe/heartbeat', [
        'operator' => 'HeartBeat',
        'info' => ['DeviceID' => '1028247', 'Ip' => '192.168.100.100'],
    ])->assertOk();
    $this->postJson('/Subscribe/heartbeat', [
        'operator' => 'HeartBeat',
        'info' => ['DeviceID' => '1028247', 'Ip' => '192.168.100.100'],
    ])->assertOk();

    $this->assertDatabaseCount('discovered_devices', 1);
    $this->assertDatabaseHas('discovered_devices', [
        'serial_number' => '1028247',
        'device_type' => 'AI Camera',
        'attempt_count' => 2,
    ]);
});

it('turns an allowed verify event into one punch keyed by the ID card and ignores replays of the same body', function () {
    $device = Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC']);
    $body = cameraVerifyBody(['IdCard' => '666']);

    $this->call('POST', '/Subscribe/Verify', content: $body)->assertOk()->assertJson(['code' => 200]);
    $this->call('POST', '/Subscribe/Verify', content: $body)->assertOk()->assertJson(['code' => 200]);

    $this->assertDatabaseCount('camera_events', 1);
    $punch = AttendancePunch::query()->sole();
    expect($punch->device_id)->toBe($device->id)
        ->and($punch->pin)->toBe('666')
        ->and($punch->occurred_at_local)->toBe('2026-11-26 09:18:49')
        ->and($punch->camera_event_id)->toBe(CameraEvent::query()->sole()->id)
        ->and(CameraEvent::query()->sole()->status)->toBe(CameraEvent::STATUS_PUNCHED);
});

it('creates the employee and device link for an unknown ID card, like the ADMS upload path', function () {
    $device = Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC']);

    $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['IdCard' => '666']))->assertOk();

    $this->assertDatabaseHas('employees', [
        'company_id' => $device->company_id,
        'employee_number' => '666',
        'name' => 'Device PIN 666',
    ]);
    $deviceEmployee = DeviceEmployee::query()->where('device_id', $device->id)->where('pin', '666')->sole();
    expect(AttendancePunch::query()->sole()->device_employee_id)->toBe($deviceEmployee->id);
});

it('stamps the punch with the camera attendance status', function () {
    Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC', 'camera_attendance_status' => '1']);

    $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['IdCard' => '666']))->assertOk();

    expect(AttendancePunch::query()->sole()->status_code)->toBe('1');
});

it('leaves the punch status empty when the camera has no attendance status', function () {
    Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC']);

    $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['IdCard' => '666']))->assertOk();

    expect(AttendancePunch::query()->sole()->status_code)->toBeNull();
});

it('marks the camera as seen when it pushes a verify event', function () {
    $device = Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC', 'last_seen_at' => null]);

    $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['IdCard' => '666']), server: ['REMOTE_ADDR' => '192.168.100.100'])->assertOk();

    expect($device->fresh()->last_seen_at)->not->toBeNull()
        ->and($device->fresh()->isOnline())->toBeTrue();
});

it('falls back to the camera person id when the verify event has no ID card', function () {
    Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC']);

    $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['IdCard' => '']))->assertOk();

    expect(AttendancePunch::query()->sole()->pin)->toBe('7');
});

it('stores a rejected or unregistered verify event without creating a punch', function (int $verifyStatus) {
    Device::factory()->create(['camera_device_id' => '1028247']);

    $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['VerifyStatus' => $verifyStatus]))
        ->assertOk();

    $this->assertDatabaseCount('camera_events', 1);
    $this->assertDatabaseCount('attendance_punches', 0);
    expect(CameraEvent::query()->sole()->verify_status)->toBe($verifyStatus);
})->with([2, 3]);

it('stores an event from an unknown camera without a device or punch and still acknowledges it', function () {
    $response = $this->call('POST', '/Subscribe/Verify', content: cameraVerifyBody(['DeviceID' => '999999']));

    $response->assertOk()->assertJson(['code' => 200]);
    $event = CameraEvent::query()->sole();
    expect($event->device_id)->toBeNull()
        ->and($event->status)->toBe(CameraEvent::STATUS_UNKNOWN_DEVICE);
    $this->assertDatabaseCount('attendance_punches', 0);
});

it('stores snap pushes without creating a punch', function () {
    Device::factory()->create(['camera_device_id' => '1028247']);

    $body = json_encode(['operator' => 'SnapPush', 'info' => ['DeviceID' => '1028247', 'ObjectType' => 1]], JSON_THROW_ON_ERROR);
    $this->call('POST', '/Subscribe/Snap', content: $body)->assertOk()->assertJson(['code' => 200]);

    $event = CameraEvent::query()->sole();
    expect($event->operator)->toBe('SnapPush')
        ->and($event->object_type)->toBe(1);
    $this->assertDatabaseCount('attendance_punches', 0);
});

it('rejects a push that is not valid JSON', function () {
    $this->call('POST', '/Subscribe/Verify', content: 'not json')
        ->assertStatus(400)
        ->assertJson(['code' => 400]);

    $this->assertDatabaseCount('camera_events', 0);
});

it('stores the face image in a per-day folder and keeps only a reference to it in the raw payload', function () {
    Storage::fake(CameraSnapshotStorage::DISK);
    Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC']);
    $body = cameraVerifyBody(['IdCard' => '666', 'SanpPic' => base64_encode('image-bytes')]);

    $this->call('POST', '/Subscribe/Verify', content: $body)->assertOk();

    $event = CameraEvent::query()->sole();
    expect($event->snapshot_path)->toBe(now()->format('Y-m-d').'/'.hash('sha256', $body).'.jpg')
        ->and(Storage::disk(CameraSnapshotStorage::DISK)->get($event->snapshot_path))->toBe('image-bytes')
        ->and($event->raw_payload)->not->toContain(base64_encode('image-bytes'))
        ->toContain('stored:'.$event->snapshot_path)
        ->and($event->payload_sha256)->toBe(hash('sha256', $body));
});

it('prunes camera events and their images older than each device retention and keeps the punches', function () {
    Storage::fake(CameraSnapshotStorage::DISK);
    $disk = Storage::disk(CameraSnapshotStorage::DISK);
    $device = Device::factory()->create(['camera_device_id' => '1028247', 'camera_retention_days' => 7]);
    $unlimited = Device::factory()->create(['camera_device_id' => '5555', 'camera_retention_days' => null]);

    $old = CameraEvent::factory()->create(['device_id' => $device->id, 'received_at' => now()->subDays(8), 'snapshot_path' => '2026-01-01/old.jpg']);
    $recent = CameraEvent::factory()->create(['device_id' => $device->id, 'received_at' => now()->subDays(6), 'snapshot_path' => '2026-01-07/recent.jpg']);
    $kept = CameraEvent::factory()->create(['device_id' => $unlimited->id, 'received_at' => now()->subDays(40), 'snapshot_path' => '2026-01-20/kept.jpg']);
    $punch = AttendancePunch::factory()->create(['device_id' => $device->id, 'camera_event_id' => $old->id]);
    foreach (['2026-01-01/old.jpg', '2026-01-07/recent.jpg', '2026-01-20/kept.jpg'] as $path) {
        $disk->put($path, 'image');
    }

    $this->artisan('app:camera-prune-snapshots')->assertSuccessful();

    $this->assertDatabaseMissing('camera_events', ['id' => $old->id]);
    $this->assertDatabaseHas('camera_events', ['id' => $recent->id]);
    $this->assertDatabaseHas('camera_events', ['id' => $kept->id]);
    $disk->assertMissing('2026-01-01/old.jpg');
    $disk->assertExists('2026-01-07/recent.jpg');
    $disk->assertExists('2026-01-20/kept.jpg');
    expect($disk->directories())->not->toContain('2026-01-01')
        ->and($punch->fresh()->camera_event_id)->toBeNull();
});

it('serves a snapshot only to users of the camera event company', function () {
    Storage::fake(CameraSnapshotStorage::DISK);
    $company = Company::factory()->create();
    $device = Device::factory()->create(['company_id' => $company->id, 'camera_device_id' => '1028247']);
    Storage::disk(CameraSnapshotStorage::DISK)->put('2026-11-26/face.jpg', 'image-bytes');
    $event = CameraEvent::factory()->create([
        'company_id' => $company->id,
        'device_id' => $device->id,
        'snapshot_path' => '2026-11-26/face.jpg',
    ]);

    $member = User::factory()->create();
    $member->companies()->attach($company);

    $this->actingAs($member)->get(route('camera.snapshots.show', $event))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
    $this->actingAs(User::factory()->create())->get(route('camera.snapshots.show', $event))->assertForbidden();
});

it('stores a face image the camera sends as a top-level SanpPic', function () {
    Storage::fake(CameraSnapshotStorage::DISK);
    Device::factory()->create(['camera_device_id' => '1028247', 'timezone' => 'UTC']);
    $body = json_encode([
        'operator' => 'VerifyPush',
        'info' => ['DeviceID' => '1028247', 'IdCard' => '666', 'VerifyStatus' => 1, 'CreateTime' => '2026-11-26T09:18:49'],
        'SanpPic' => base64_encode('image-bytes'),
    ], JSON_THROW_ON_ERROR);

    $this->call('POST', '/Subscribe/Verify', content: $body)->assertOk();

    $event = CameraEvent::query()->sole();
    expect($event->snapshot_path)->not->toBeNull()
        ->and(Storage::disk(CameraSnapshotStorage::DISK)->get($event->snapshot_path))->toBe('image-bytes')
        ->and($event->raw_payload)->toContain('"SanpPic":"stored:'.$event->snapshot_path.'"')
        ->and($event->raw_payload)->not->toContain(base64_encode('image-bytes'));
});
