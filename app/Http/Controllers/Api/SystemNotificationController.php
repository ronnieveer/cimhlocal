<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemNotification;
use App\Services\SystemNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemNotificationController extends Controller
{
    public function __construct(private readonly SystemNotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = $this->notifications->list($request->user(), $filters);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function read(Request $request, SystemNotification $notification): JsonResponse
    {
        return response()->json([
            'notification' => $this->notifications->markRead($request->user(), $notification),
        ]);
    }

    public function unread(Request $request, SystemNotification $notification): JsonResponse
    {
        return response()->json([
            'notification' => $this->notifications->markUnread($request->user(), $notification),
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        return response()->json([
            'updated' => $this->notifications->markAllRead($request->user()),
        ]);
    }
}
