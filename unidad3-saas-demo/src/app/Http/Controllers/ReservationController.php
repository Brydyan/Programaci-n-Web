<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationStatusRequest;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::query()->with('tenant')->active();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date('date_from')->format('Y-m-d'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date('date_to')->format('Y-m-d'));
        }

        $reservations = $query
            ->orderBy('date')
            ->orderBy('time')
            ->paginate((int) $request->integer('per_page', 50));

        return response()->json([
            'data' => $reservations->items(),
            'pagination' => [
                'current_page' => $reservations->currentPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
                'last_page' => $reservations->lastPage(),
            ],
        ]);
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

        return response()->json($reservation->fresh()->load('tenant'));
    }

    public function destroy(Reservation $reservation): Response
    {
        if ($reservation->status !== Reservation::STATUS_CANCELLED) {
            $reservation->cancel();
        }

        return response()->noContent();
    }
}
