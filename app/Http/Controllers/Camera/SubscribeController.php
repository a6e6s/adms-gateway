<?php

namespace App\Http\Controllers\Camera;

use App\Http\Controllers\Controller;
use App\Services\Camera\RecordCameraEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SubscribeController extends Controller
{
    public function heartbeat(Request $request, RecordCameraEvent $events): JsonResponse
    {
        $payload = $this->payload($request);
        if ($payload === null) {
            return $this->invalidPayload();
        }

        $events->heartbeat(is_array($payload['info'] ?? null) ? $payload['info'] : [], $request->ip());

        return $this->acknowledge();
    }

    public function verify(Request $request, RecordCameraEvent $events): JsonResponse
    {
        $payload = $this->payload($request);
        if ($payload === null) {
            return $this->invalidPayload();
        }

        $events->verify($payload, $request->getContent(), $request->ip());

        return $this->acknowledge();
    }

    public function snap(Request $request, RecordCameraEvent $events): JsonResponse
    {
        $payload = $this->payload($request);
        if ($payload === null) {
            return $this->invalidPayload();
        }

        $events->snap($payload, $request->getContent(), $request->ip());

        return $this->acknowledge();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function payload(Request $request): ?array
    {
        $payload = json_decode($request->getContent(), true);

        return is_array($payload) ? $payload : null;
    }

    private function acknowledge(): JsonResponse
    {
        return response()->json(['code' => 200, 'desc' => 'OK']);
    }

    private function invalidPayload(): JsonResponse
    {
        return response()->json(['code' => 400, 'desc' => 'Invalid JSON payload'], SymfonyResponse::HTTP_BAD_REQUEST);
    }
}
