<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Jobs\SendConfirmationEmail;
use App\Models\Order;
use App\Support\PerformanceCache;
use App\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const MAX_PER_PAGE = 100;

    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) app(TenantManager::class)->id();
        $page = max(1, (int) $request->integer('page', 1));
        $perPage = min(self::MAX_PER_PAGE, max(1, (int) $request->integer('per_page', 50)));
        $status = $request->filled('status') ? $request->string('status')->toString() : null;
        $cacheKey = PerformanceCache::orderIndexKey((int) $tenantId, $page, $perPage, $status);

        $payload = PerformanceCache::listingStore()
            ->tags(["tenant:{$tenantId}:orders"])
            ->remember($cacheKey, PerformanceCache::ORDERS_TTL, function () use ($request, $perPage, $status) {
                $query = Order::query()->withRelations();

                if ($status !== null) {
                    $query->byStatus($status);
                }

                $orders = $query->recent()->paginate($perPage);

                return [
                    'data' => $orders->items(),
                    'pagination' => [
                        'current_page' => $orders->currentPage(),
                        'per_page' => $orders->perPage(),
                        'total' => $orders->total(),
                        'last_page' => $orders->lastPage(),
                    ],
                ];
            });

        return response()->json($payload);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json($order->load('tenant'));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? Order::STATUS_PENDING;

        $order = Order::create($data);
        SendConfirmationEmail::dispatch($order);

        return response()->json($order->load('tenant'), 201);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order->update($request->validated());

        return response()->json($order->fresh()->load('tenant'));
    }

    public function destroy(Order $order): Response
    {
        if (! $order->isCancellable()) {
            throw ValidationException::withMessages([
                'status' => "No se puede eliminar un pedido en estado {$order->status}.",
            ]);
        }

        $order->delete();

        return response()->noContent();
    }
}
