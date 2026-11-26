<?php

use App\Models\Booking;
use App\Models\Slot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('успешное бронирование свободного будущего слота', function () {
    $startsAt = now()->addDay()->setTime(10, 0);
    $slot = Slot::create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHour(),
    ]);

    $response = $this->postJson('/api/bookings', [
        'slot_id' => $slot->id,
        'customer_name' => 'Иван Иванов',
        'customer_email' => 'ivan@example.com',
    ]);

    $response->assertCreated()->assertJsonStructure(['id']);

    $this->assertDatabaseHas('bookings', [
        'slot_id' => $slot->id,
        'customer_name' => 'Иван Иванов',
        'customer_email' => 'ivan@example.com',
        'canceled_at' => null,
    ]);
});

test('повторный запрос на занятый слот возвращает 409', function () {
    $startsAt = now()->addDay()->setTime(11, 0);
    $slot = Slot::create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHour(),
    ]);

    $payload = [
        'slot_id' => $slot->id,
        'customer_name' => 'Иван Иванов',
        'customer_email' => 'ivan@example.com',
    ];

    $this->postJson('/api/bookings', $payload)->assertCreated();
    $this->postJson('/api/bookings', $payload)->assertStatus(409);

    expect(Booking::where('slot_id', $slot->id)->whereNull('canceled_at')->count())->toBe(1);
});
