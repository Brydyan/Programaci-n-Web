<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationStatusRequest;
use App\Jobs\SendReservationConfirmation;
use App\Models\Reservation;
use App\Support\PerformanceCache;
use App\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) app(TenantManager::class)->id();
        $page = max(1, (int) $request->integer('page', 1));
        $perPage = max(1, (int) $request->integer('per_page', 50));
        $status = $request->filled('status') ? $request->string('status')->toString() : null;
        $dateFrom = $request->filled('date_from') ? $request->date('date_from')->format('Y-m-d') : null;
        $dateTo = $request->filled('date_to') ? $request->date('date_to')->format('Y-m-d') : null;
        $cacheKey = PerformanceCache::reservationIndexKey((int) $tenantId, $page, $perPage, $status, $dateFrom, $dateTo);

        $payload = PerformanceCache::listingStore()
            ->tags(["tenant:{$tenantId}:reservations"])
            ->remember($cacheKey, PerformanceCache::RESERVATIONS_TTL, function () use ($perPage, $status, $dateFrom, $dateTo) {
                $query = Reservation::query()->withRelations()->active();

                if ($status !== null) {
                    $query->where('status', $status);
                }

                if ($dateFrom !== null) {
                    $query->whereDate('date', '>=', $dateFrom);
                }

                if ($dateTo !== null) {
                    $query->whereDate('date', '<=', $dateTo);
                }

                $reservations = $query
                    ->orderBy('date')
                    ->orderBy('time')
                    ->paginate($perPage);

                return [
                    'data' => $reservations->items(),
                    'pagination' => [
                        'current_page' => $reservations->currentPage(),
                        'per_page' => $reservations->perPage(),
                        'total' => $reservations->total(),
                        'last_page' => $reservations->lastPage(),
                    ],
                ];
            });

        return response()->json($payload);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        return response()->json($reservation->load('tenant'));
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['availability']);

        $reservation = Reservation::create($data + [
            'status' => Reservation::STATUS_DRAFT,
        ]);

        return response()->json($reservation->load('tenant'), 201);
    }

    public function updateStatus(UpdateReservationStatusRequest $request, Reservation $reservation): JsonResponse
    {
        $status = $request->validated('status');

        if ($status === Reservation::STATUS_CANCELLED) {
            $reservation->cancel();
        } else {
            $reservation->update(['status' => $status]);
        }

        $fresh = $reservation->fresh()->load('tenant');
        if ($status === Reservation::STATUS_CONFIRMED) {
            SendReservationConfirmation::dispatch($fresh);
        }

        return response()->json($fresh);
    }

    public function destroy(Reservation $reservation): Response
    {
        if ($reservation->status !== Reservation::STATUS_CANCELLED) {
            $reservation->cancel();
        }

        return response()->noContent();
    }
}
