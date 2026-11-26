<?php

namespace App\Services\Camera;

use App\Models\AttendancePunch;
use App\Models\CameraEvent;
use App\Models\Device;
use App\Models\DiscoveredDevice;
use App\Services\Adms\AttendanceIdentity;
use App\Services\Adms\DeviceEmployeeProvisioner;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Illuminate\Support\Facades\DB;

class RecordCameraEvent
{
    private const VERIFY_ALLOWED = 1;

    public const DISCOVERED_DEVICE_TYPE = 'AI Camera';

    public function __construct(
        private AttendanceIdentity $identity,
        private DeviceEmployeeProvisioner $provisioner,
        private CameraSnapshotStorage $snapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $info
     */
    public function heartbeat(array $info, ?string $sourceIp): void
    {
        $cameraDeviceId = $this->stringField($info, 'DeviceID', 64);
        if ($cameraDeviceId === null) {
            return;
        }

        $matchedDevices = $this->touchCameraDevice($cameraDeviceId, $sourceIp);

        if ($matchedDevices === 0) {
            $this->recordDiscovery($cameraDeviceId, $sourceIp);
        }
    }

    private function touchCameraDevice(string $cameraDeviceId, ?string $sourceIp): int
    {
        return Device::query()
            ->where('camera_device_id', $cameraDeviceId)
            ->update([
                'last_seen_at' => now(),
                'last_seen_ip' => $sourceIp,
                'updated_at' => now(),
            ]);
    }

    private function recordDiscovery(string $cameraDeviceId, ?string $sourceIp): void
    {
        $discovery = DiscoveredDevice::query()->firstOrCreate(
            ['serial_number' => $cameraDeviceId],
            ['first_seen_at' => now(), 'last_seen_at' => now()],
        );

        DiscoveredDevice::query()->whereKey($discovery->getKey())->increment('attempt_count', 1, [
            'last_seen_at' => now(),
            'last_seen_ip' => $sourceIp,
            'device_type' => self::DISCOVERED_DEVICE_TYPE,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verify(array $payload, string $rawBody, ?string $sourceIp): CameraEvent
    {
        return $this->store('VerifyPush', $payload, $rawBody, $sourceIp, isVerify: true);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function snap(array $payload, string $rawBody, ?string $sourceIp): CameraEvent
    {
        return $this->store('SnapPush', $payload, $rawBody, $sourceIp, isVerify: false);
    }

    /**
     * Stores the raw body once (keyed by its SHA-256), so camera replays are acknowledged without duplicating rows or punches.
     *
     * @param  array<string, mixed>  $payload
     */
    private function store(string $operator, array $payload, string $rawBody, ?string $sourceIp, bool $isVerify): CameraEvent
    {
        $info = is_array($payload['info'] ?? null) ? $payload['info'] : [];
        $payloadHash = hash('sha256', $rawBody);

        return DB::transaction(function () use ($operator, $payload, $info, $rawBody, $sourceIp, $isVerify, $payloadHash): CameraEvent {
            $cameraDeviceId = $this->stringField($info, 'DeviceID', 64);
            if ($cameraDeviceId !== null) {
                $this->touchCameraDevice($cameraDeviceId, $sourceIp);
            }

            $existing = CameraEvent::query()->where('payload_sha256', $payloadHash)->first();
            if ($existing !== null) {
                return $existing;
            }

            $device = $cameraDeviceId === null
                ? null
                : Device::query()->where('camera_device_id', $cameraDeviceId)->lockForUpdate()->first();

            $verifyStatus = $isVerify ? $this->intField($info, 'VerifyStatus') : null;
            $personId = $isVerify ? $this->stringField($info, 'PersonID', 64) : null;
            $employeePin = $isVerify ? ($this->stringField($info, 'IdCard', 64) ?? $personId) : null;
            $deviceCreatedAt = $this->stringField($info, 'CreateTime', 40);
            $receivedAt = now();

            $encodedImage = $this->encodedImage($payload);
            $snapshotPath = $encodedImage === null
                ? null
                : $this->snapshots->store($encodedImage, $payloadHash, $receivedAt);

            $event = CameraEvent::query()->create([
                'company_id' => $device?->company_id,
                'device_id' => $device?->id,
                'operator' => $operator,
                'camera_device_id' => $cameraDeviceId,
                'source_ip' => $sourceIp,
                'payload_sha256' => $payloadHash,
                'raw_payload' => $snapshotPath === null ? $rawBody : $this->bodyWithSnapshotReference($payload, $snapshotPath),
                'snapshot_path' => $snapshotPath,
                'status' => $device === null ? CameraEvent::STATUS_UNKNOWN_DEVICE : CameraEvent::STATUS_RECORDED,
                'verify_status' => $verifyStatus,
                'person_id' => $personId,
                'person_name' => $isVerify ? $this->stringField($info, 'Name', 255) : null,
                'similarity' => $isVerify ? $this->similarity($info) : null,
                'object_type' => $isVerify ? null : $this->intField($info, 'ObjectType'),
                'device_created_at' => $deviceCreatedAt,
                'received_at' => $receivedAt,
            ]);

            if ($device !== null && $isVerify && $verifyStatus === self::VERIFY_ALLOWED && $employeePin !== null) {
                $this->recordPunch($device, $event, $employeePin, $deviceCreatedAt);
            }

            return $event;
        });
    }

    /**
     * The camera sends the face image as a top-level SanpPic, but older captures nested it under info.
     *
     * @param  array<string, mixed>  $payload
     */
    private function encodedImage(array $payload): ?string
    {
        if (is_string($payload['SanpPic'] ?? null)) {
            return $payload['SanpPic'];
        }

        return is_string($payload['info']['SanpPic'] ?? null) ? $payload['info']['SanpPic'] : null;
    }

    /**
     * Keeps the stored body as the camera sent it, except that the base64 image is replaced by its disk path.
     *
     * @param  array<string, mixed>  $payload
     */
    private function bodyWithSnapshotReference(array $payload, string $snapshotPath): string
    {
        $reference = 'stored:'.$snapshotPath;
        if (isset($payload['SanpPic'])) {
            $payload['SanpPic'] = $reference;
        } else {
            $payload['info']['SanpPic'] = $reference;
        }

        return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function recordPunch(Device $device, CameraEvent $event, string $employeePin, ?string $createTime): void
    {
        $occurredAt = $this->parseDeviceTime($createTime, $device->timezone);
        if ($occurredAt === null) {
            return;
        }

        $occurredAtLocal = $occurredAt->format('Y-m-d H:i:s');
        $deduplicationHash = $this->identity->hash($device->id, [$employeePin, $occurredAtLocal]);

        $alreadyRecorded = AttendancePunch::query()
            ->where('device_id', $device->id)
            ->where('deduplication_hash', $deduplicationHash)
            ->exists();
        if ($alreadyRecorded) {
            return;
        }

        $deviceEmployee = $this->provisioner->provision($device->company_id, $device->id, $employeePin);

        AttendancePunch::query()->create([
            'company_id' => $device->company_id,
            'device_id' => $device->id,
            'camera_event_id' => $event->id,
            'device_employee_id' => $deviceEmployee->id,
            'pin' => $employeePin,
            'status_code' => $device->camera_attendance_status,
            'occurred_at_local' => $occurredAtLocal,
            'occurred_at_utc' => $occurredAt->setTimezone(new DateTimeZone('UTC')),
            'timezone' => $device->timezone,
            'time_quality' => 'resolved',
            'raw_fields' => [
                'PersonID' => $event->person_id,
                'IdCard' => $employeePin,
                'CreateTime' => $createTime,
                'VerifyStatus' => $event->verify_status,
                'Similarity1' => $event->similarity,
            ],
            'deduplication_hash' => $deduplicationHash,
            'identity_version' => 1,
            'received_at' => $event->received_at,
        ]);

        $event->forceFill(['status' => CameraEvent::STATUS_PUNCHED])->save();
    }

    private function parseDeviceTime(?string $createTime, string $timezone): ?DateTimeImmutable
    {
        if ($createTime === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($createTime, new DateTimeZone($timezone));
        } catch (Exception) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function similarity(array $info): ?string
    {
        $value = $info['Similarity1'] ?? null;

        return is_numeric($value) ? number_format((float) $value, 2, '.', '') : null;
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function stringField(array $info, string $key, int $maxLength): ?string
    {
        $value = $info[$key] ?? null;
        if (! is_scalar($value) || (string) $value === '') {
            return null;
        }

        return mb_substr((string) $value, 0, $maxLength);
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function intField(array $info, string $key): ?int
    {
        $value = $info[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }
}
