<?php

namespace App\Models;

use Database\Factories\CameraEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CameraEvent extends Model
{
    /** @use HasFactory<CameraEventFactory> */
    use HasFactory;

    public const STATUS_RECORDED = 'recorded';

    public const STATUS_PUNCHED = 'punched';

    public const STATUS_UNKNOWN_DEVICE = 'unknown_device';

    protected $fillable = [
        'company_id',
        'device_id',
        'operator',
        'camera_device_id',
        'source_ip',
        'payload_sha256',
        'raw_payload',
        'snapshot_path',
        'status',
        'verify_status',
        'person_id',
        'person_name',
        'similarity',
        'object_type',
        'device_created_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return ['received_at' => 'immutable_datetime', 'similarity' => 'decimal:2'];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
