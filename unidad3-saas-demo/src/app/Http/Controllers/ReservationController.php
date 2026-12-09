<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationStatusRequest;
use App\Jobs\SendReservationConfirmation;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Rules\CheckReservationAvailability;
use App\Support\PerformanceCache;
use App\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    private const MAX_PER_PAGE = 100;

    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) app(TenantManager::class)->id();
        $page = max(1, (int) $request->integer('page', 1));
        $perPage = min(self::MAX_PER_PAGE, max(1, (int) $request->integer('per_page', 50)));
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
        $tenantId = (int) (app(TenantManager::class)->id() ?? $request->user()?->tenant_id);

        $availability = [
            'date' => $data['date'],
            'time' => $data['time'],
            'duration' => $data['duration'],
            'tenant_id' => $tenantId,
        ];

        $reservation = DB::transaction(function () use ($data, $availability, $tenantId) {
            $this->lockTenant($tenantId);
            $this->assertAvailable($availability);

            return Reservation::create($data + [
                'status' => Reservation::STATUS_DRAFT,
            ]);
        });

        return response()->json($reservation->load('tenant'), 201);
    }

    public function updateStatus(UpdateReservationStatusRequest $request, Reservation $reservation): JsonResponse
    {
        $status = $request->validated('status');

        $fresh = DB::transaction(function () use ($reservation, $status) {
            $tenantId = (int) $reservation->tenant_id;
            $this->lockTenant($tenantId);

            if ($status === Reservation::STATUS_CONFIRMED) {
                $this->assertAvailable([
                    'date' => $reservation->date->format('Y-m-d'),
                    'time' => substr((string) $reservation->time, 0, 5),
                    'duration' => $reservation->duration,
                    'tenant_id' => $tenantId,
                ], $reservation->id);
            }

            if ($status === Reservation::STATUS_CANCELLED) {
                $reservation->cancel();
            } else {
                $reservation->update(['status' => $status]);
            }

            return $reservation->fresh()->load('tenant');
        });

        if ($status === Reservation::STATUS_CONFIRMED) {
            SendReservationConfirmation::dispatch($fresh);
        }

        return response()->json($fresh);
    }

    public function destroy(Reservation $reservation): Response
    {
        if ($reservation->status === Reservation::STATUS_CANCELLED) {
            return response()->noContent();
        }

        if (! $reservation->canTransitionTo(Reservation::STATUS_CANCELLED)) {
            throw ValidationException::withMessages([
                'status' => "No se puede cancelar una reserva en estado {$reservation->status}.",
            ]);
        }

        $reservation->cancel();

        return response()->noContent();
    }

    /**
     * Serialize reservation writes for one tenant.
     *
     * Existing rows cannot be locked when the slot is still empty, so the
     * tenant row is the portable lock anchor. This is intentionally coarser
     * than tenant+day: correctness first, and reservations per tenant-day
     * are low volume.
     */
    private function lockTenant(int $tenantId): void
    {
        Tenant::query()->whereKey($tenantId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Re-run the availability rule inside the locked transaction and surface
     * its message as a normal 422 validation error on `availability`.
     */
    private function assertAvailable(array $availability, ?int $excludeId = null): void
    {
        $message = null;

        (new CheckReservationAvailability($excludeId))->validate(
            'availability',
            $availability,
            function (string $failMessage) use (&$message): void {
                $message = $failMessage;
            },
        );

        if ($message !== null) {
            throw ValidationException::withMessages(['availability' => $message]);
        }
    }
}
