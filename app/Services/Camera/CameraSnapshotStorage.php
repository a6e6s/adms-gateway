<?php

namespace App\Services\Camera;

use App\Models\CameraEvent;
use DateTimeInterface;
use Illuminate\Support\Facades\Storage;

class CameraSnapshotStorage
{
    public const DISK = 'camera_snapshots';

    /**
     * Writes a base64 face image to a per-day directory and returns its path relative to the disk root.
     */
    public function store(string $encodedImage, string $fileName, DateTimeInterface $receivedAt): ?string
    {
        $base64 = preg_replace('/^data:image\/[\w.+-]+;base64,/', '', $encodedImage) ?? '';
        $bytes = base64_decode($base64, true);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $path = $receivedAt->format('Y-m-d').'/'.$fileName.'.jpg';
        Storage::disk(self::DISK)->put($path, $bytes);

        return $path;
    }

    public function absolutePath(string $path): string
    {
        return Storage::disk(self::DISK)->path($path);
    }

    public function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    public function exists(string $path): bool
    {
        return Storage::disk(self::DISK)->exists($path);
    }

    /**
     * Removes day directories that no longer contain any snapshot.
     */
    public function removeEmptyDirectories(): void
    {
        $disk = Storage::disk(self::DISK);

        foreach ($disk->directories() as $directory) {
            if ($disk->allFiles($directory) === []) {
                $disk->deleteDirectory($directory);
            }
        }
    }

    public function url(CameraEvent $event): ?string
    {
        if ($event->snapshot_path === null) {
            return null;
        }

        return route('camera.snapshots.show', $event);
    }
}
