<?php

namespace App\Http\Controllers\API\Iap;

use App\Http\Controllers\Controller;
use App\Services\Iap\Exceptions\IapException;
use App\Services\Iap\WebhookProcessingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IapWebhookController extends Controller
{
    public function __construct(
        private readonly WebhookProcessingService $webhookService
    ) {
    }

    public function google(Request $request): JsonResponse
    {
        try {
            $token = $request->query('token') ?: $request->bearerToken();
            $notification = $this->webhookService->handleGoogleRtdn($request->all(), $token);

            return response()->json([
                'success' => true,
                'data' => [
                    'notification_id' => $notification->notification_id,
                    'status' => $notification->status,
                ],
            ]);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }

    public function apple(Request $request): JsonResponse
    {
        try {
            $notification = $this->webhookService->handleAppleNotification($request->all());

            return response()->json([
                'success' => true,
                'data' => [
                    'notification_id' => $notification->notification_id,
                    'status' => $notification->status,
                ],
            ]);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }
}
