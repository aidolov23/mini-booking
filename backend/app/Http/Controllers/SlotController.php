<?php

namespace App\Http\Controllers;

use App\Models\Slot;
use Illuminate\Http\JsonResponse;

class SlotController extends Controller
{
    public function index(): JsonResponse
    {
        // Активные брони грузим одним запросом, без N+1
        $slots = Slot::with('activeBooking')->orderBy('starts_at')->get();

        return response()->json($slots->map(fn (Slot $slot) => [
            'id' => $slot->id,
            'starts_at' => $slot->starts_at->toIso8601String(),
            'ends_at' => $slot->ends_at->toIso8601String(),
            'status' => $this->status($slot),
            'booking_id' => $slot->activeBooking?->id,
        ]));
    }

    // Прошедший слот всегда past, даже если на нём есть бронь
    private function status(Slot $slot): string
    {
        if ($slot->starts_at->lte(now())) {
            return 'past';
        }

        return $slot->activeBooking ? 'booked' : 'free';
    }
}
