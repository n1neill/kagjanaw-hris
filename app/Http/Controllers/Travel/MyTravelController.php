<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed-in employee's own official travel (view only).
 */
class MyTravelController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return view('employees.no-record');
        }

        return view('travel.my', [
            'records' => $employee->travelRecords()
                ->orderByDesc('departure_date')
                ->orderByDesc('id')
                ->get(),
        ]);
    }
}
