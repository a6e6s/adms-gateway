<?php

namespace App\Http\Controllers\Camera;

use App\Http\Controllers\Controller;
use App\Models\CameraEvent;
use App\Services\Camera\CameraSnapshotStorage;
use App\Services\CompanyAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SnapshotController extends Controller
{
    public function show(Request $request, CameraEvent $cameraEvent, CameraSnapshotStorage $snapshots): Response
    {
        $user = $request->user();
        abort_unless($user !== null && CompanyAccess::owns($user, $cameraEvent), 403);

        $path = $cameraEvent->snapshot_path;
        abort_if($path === null || ! $snapshots->exists($path), 404);

        return response()->file($snapshots->absolutePath($path), ['Content-Type' => 'image/jpeg']);
    }
}
