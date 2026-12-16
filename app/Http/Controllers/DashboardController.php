<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\HoursCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const COLUMNS = ['user_id', 'date', 'am_status', 'pm_status', 'count_outside_period', 'am_count_closed', 'pm_count_closed', ...AttendanceRecord::TIMES];

    public function hours(Request $request, HoursCalculator $calculator): View
    {
        return $this->show($request->user(), $calculator);
    }

    public function index(Request $request, HoursCalculator $calculator): View
    {
        if ($request->user()->role !== 'admin') {
            return $this->show($request->user(), $calculator);
        }

        $people = User::where('role', 'user')->orderBy('name')->orderBy('id')->paginate(25);
        $records = AttendanceRecord::whereIn('user_id', $people->getCollection()->modelKeys())
            ->get(self::COLUMNS)->groupBy('user_id');
        $totals = $people->getCollection()->mapWithKeys(fn (User $person) => [
            $person->id => $calculator->summary($records->get($person->id, []), $person),
        ]);

        return view('admin-dashboard', compact('people', 'totals'));
    }

    public function show(User $person, HoursCalculator $calculator): View
    {
        abort_unless($person->role === 'user', 404);
        $query = AttendanceRecord::where('user_id', $person->id)->select(self::COLUMNS);
        $summary = $calculator->summary((clone $query)->cursor(), $person);
        $days = $query->orderByDesc('date')->paginate(15);

        return view('dashboard', compact('person', 'summary', 'days') + ['calculator' => $calculator]);
    }
}
