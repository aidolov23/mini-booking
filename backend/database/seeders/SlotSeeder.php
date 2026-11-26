<?php

namespace Database\Seeders;

use App\Models\Slot;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    /**
     * Создаёт часовые слоты на 7 календарных дней, начиная с сегодня.
     * Каждый день: 9 слотов с 09:00 до 18:00. Идемпотентно: firstOrCreate
     * по starts_at, поэтому повторный запуск не создаёт дубликатов.
     */
    public function run(): void
    {
        for ($day = 0; $day < 7; $day++) {
            for ($hour = 9; $hour < 18; $hour++) {
                $startsAt = now()->addDays($day)->setTime($hour, 0);

                Slot::firstOrCreate(
                    ['starts_at' => $startsAt],
                    ['ends_at' => $startsAt->copy()->addHour()],
                );
            }
        }
    }
}
