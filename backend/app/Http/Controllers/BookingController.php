<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Slot;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $booking = DB::transaction(function () use ($validated) {
                $slot = Slot::findOrFail($validated['slot_id']);

                if ($slot->starts_at->lte(now())) {
                    abort(409, 'Слот уже прошёл');
                }

                $hasActiveBooking = Booking::where('slot_id', $slot->id)
                    ->whereNull('canceled_at')
                    ->exists();

                if ($hasActiveBooking) {
                    abort(409, 'Слот уже занят');
                }

                return Booking::create([
                    'slot_id' => $slot->id,
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Гонка: другой запрос успел забронировать слот между проверкой и вставкой
            return response()->json(['message' => 'Слот уже занят'], 409);
        }

        return response()->json(['id' => $booking->id], 201);
    }

    public function destroy(int $id)
    {
        $booking = Booking::find($id);

        if ($booking === null) {
            return response()->json(['message' => 'Бронь не найдена'], 404);
        }

        // Повторная отмена: 404, чтобы клиент показал ошибку
        if ($booking->canceled_at !== null) {
            return response()->json(['message' => 'Бронь уже отменена'], 404);
        }

        $booking->update(['canceled_at' => now()]);

        return response()->noContent();
    }
}
