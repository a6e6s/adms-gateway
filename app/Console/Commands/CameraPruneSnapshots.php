<?php

namespace App\Console\Commands;

use App\Models\CameraEvent;
use App\Models\Device;
use App\Services\Camera\CameraSnapshotStorage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:camera-prune-snapshots')]
#[Description('Delete camera events and their snapshots older than each camera device\'s retention period')]
class CameraPruneSnapshots extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CameraSnapshotStorage $snapshots): int
    {
        $deleted = 0;

        Device::query()
            ->whereNotNull('camera_retention_days')
            ->each(function (Device $device) use ($snapshots, &$deleted): void {
                $cutoff = now()->subDays($device->camera_retention_days);

                CameraEvent::query()
                    ->where('device_id', $device->id)
                    ->where('received_at', '<', $cutoff)
                    ->chunkById(200, function ($events) use ($snapshots, &$deleted): void {
                        foreach ($events as $event) {
                            if ($event->snapshot_path !== null) {
                                $snapshots->delete($event->snapshot_path);
                            }

                            $event->delete();
                            $deleted++;
                        }
                    });
            });

        $snapshots->removeEmptyDirectories();
        $this->info("Deleted {$deleted} camera events.");

        return self::SUCCESS;
    }
}
