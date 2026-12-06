<?php

namespace App\Http\Controllers\Kiosk;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateKioskDevice;
use App\Models\WorkSchedule;
use App\Services\Attendance\ScheduleRules;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The kiosk checks in (recorded by the middleware) and learns the server's
 * time, so it can warn when its own clock has drifted, and the office hours,
 * so it can tell an employee whether a punch reads as a time-in or time-out.
 */
class KioskHeartbeatController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $device = AuthenticateKioskDevice::device($request);
        $rules = WorkSchedule::current()->rules();

        return response()->json([
            'device' => ['id' => $device->id, 'name' => $device->name, 'location' => $device->location],
            'server_time' => CarbonImmutable::now()->toIso8601String(),
            'office_hours' => [
                'am_start' => ScheduleRules::toTime($rules->amStart),
                'am_end' => ScheduleRules::toTime($rules->amEnd),
                'pm_start' => ScheduleRules::toTime($rules->pmStart),
                'pm_end' => ScheduleRules::toTime($rules->pmEnd),
            ],
        ]);
    }
}
