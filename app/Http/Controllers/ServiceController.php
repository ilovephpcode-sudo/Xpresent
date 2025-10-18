<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\Booking;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    public $durationAddMinuts = 30;

    public function index()
    {
        $services = Service::all();
        return Inertia::render('Services/Index', [
            'services' => $services
        ]);
    }

    public function getAvailableSlots(Service $service, Request $request)
    {
        $date = Carbon::parse($request->date);

        // Проверяем, что это не воскресенье
        if ($date->isSunday()) {
            return response()->json(['slots' => []]);
        }

        $slots = $this->generateTimeSlots($date, $service);

        return response()->json(['slots' => $slots]);
    }

    public function storeBooking(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'start_time' => 'required|date'
        ]);

        $service = Service::findOrFail($request->service_id);
        $startTime = Carbon::parse($request->start_time);
        $endTime = $startTime->copy()->addMinutes($service->duration + $this->durationAddMinuts );

        // Проверка времени (10:00-20:00 по МСК)
        $moscowStart = $startTime->copy()->timezone('Europe/Moscow');
        $hour = $moscowStart->hour;

        if ($hour < 10 || $hour >= 20 || $moscowStart->isSunday()) {
            return response()->json(['error' => 'Бронирование возможно только с 10:00 до 20:00 по МСК, кроме воскресенья'], 422);
        }

        // Проверка на пересечение с другими бронированиями с использованием транзакции
        return DB::transaction(function () use ($service, $startTime, $endTime, $request) {
            $conflictingBooking = Booking::where('service_id', $service->id)
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('start_time', [$startTime, $endTime->copy()->subMinute()])
                        ->orWhereBetween('end_time', [$startTime->copy()->addMinute(), $endTime])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('start_time', '<', $startTime)
                                ->where('end_time', '>', $endTime);
                        });
                })
                ->lockForUpdate() // Блокировка для предотвращения race condition
                ->exists();

            if ($conflictingBooking) {
                return response()->json(['error' => 'Выбранное время уже занято'], 422);
            }

            $booking = Booking::create([
                'service_id' => $service->id,
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'start_time' => $startTime,
                'end_time' => $endTime
            ]);

            return response()->json(['booking' => $booking]);
        });
    }

    private function generateTimeSlots(Carbon $date, Service $service): array
    {
        $slots = [];
        $startHour = 10; // 10:00 по МСК
        $endHour = 20;   // 20:00 по МСК
        $slotDuration = 30; // 30 минут минимальный слот

        for ($hour = $startHour; $hour < $endHour; $hour++) {
            for ($minute = 0; $minute < 60; $minute += $slotDuration) {
                $slotStart = $date->copy()->setTimezone('Europe/Moscow')->setTime($hour, $minute);
                $slotEnd = $slotStart->copy()->addMinutes($service->duration + $this->durationAddMinuts);

                // Проверяем, что слот полностью помещается в рабочий день
                if ($slotEnd->hour >= 20 && $slotEnd->minute > 0) {
                    continue;
                }

                // Проверяем доступность слота
                $isAvailable = !Booking::where('service_id', $service->id)
                    ->where(function ($query) use ($slotStart, $slotEnd) {
                        $query->whereBetween('start_time', [$slotStart, $slotEnd->copy()->subMinute()])
                            ->orWhereBetween('end_time', [$slotStart->copy()->addMinute(), $slotEnd])
                            ->orWhere(function ($q) use ($slotStart, $slotEnd) {
                                $q->where('start_time', '<', $slotStart)
                                    ->where('end_time', '>', $slotEnd);
                            });
                    })
                    ->exists();

                $slots[] = [
                    'time' => $slotStart->format('H:i'),
                    'datetime' => $slotStart->format('Y-m-d H:i:s'),
                    'available' => $isAvailable
                ];
            }
        }

        return $slots;
    }
}
