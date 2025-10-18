<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\Booking;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Создаем услуги
        $quadro30 = Service::create([
            'name' => 'Поездка на квадроцикле',
            'description' => '30-минутная поездка',
            'duration' => 30
        ]);

        $quadro60 = Service::create([
            'name' => 'Поездка на квадроцикле',
            'description' => '60-минутная поездка',
            'duration' => 60
        ]);

        $enduro60 = Service::create([
            'name' => 'Тур на эндуро',
            'description' => '60-минутный тур',
            'duration' => 60
        ]);

        $enduro120 = Service::create([
            'name' => 'Тур на эндуро',
            'description' => '120-минутный тур',
            'duration' => 120
        ]);

        // Заполняем занятые слоты
        $this->createBooking($quadro30, '2025-10-16 13:00:00');
        $this->createBooking($quadro30, '2025-10-16 16:00:00');
        $this->createBooking($quadro30, '2025-10-17 10:00:00');
        $this->createBooking($quadro30, '2025-10-17 11:00:00');
        $this->createBooking($quadro30, '2025-10-17 13:00:00');
        $this->createBooking($quadro30, '2025-10-17 18:00:00');

        $this->createBooking($quadro60, '2025-10-16 10:00:00');

        $this->createBooking($enduro60, '2025-10-16 10:00:00');
        $this->createBooking($enduro60, '2025-10-16 11:30:00');
        $this->createBooking($enduro60, '2025-10-16 18:30:00');

        $this->createBooking($enduro120, '2025-10-17 14:00:00');
    }

    private function createBooking(Service $service, string $startTime): void
    {
        $start = Carbon::parse($startTime);
        $end = $start->copy()->addMinutes($service->duration + 30); // +30 минут

        Booking::create([
            'service_id' => $service->id,
            'customer_name' => 'Максим' . random_int(1, 100),
            'customer_phone' => '+79651114121',
            'start_time' => $start,
            'end_time' => $end
        ]);
    }
}
