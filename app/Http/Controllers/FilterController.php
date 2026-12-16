<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalendarFilterRequest;
use App\Http\Requests\LogbookRequest;
use App\Http\Requests\UserSearchRequest;
use Illuminate\Http\RedirectResponse;

class FilterController extends Controller
{
    public function records(LogbookRequest $request): RedirectResponse
    {
        return $this->store('logbook', $request->validated('name'), $request->safe()->only(['from', 'to']));
    }

    public function users(UserSearchRequest $request): RedirectResponse
    {
        return $this->store('admin.users', $request->validated('search'));
    }

    public function calendar(CalendarFilterRequest $request): RedirectResponse
    {
        return $this->store('calendar.index', $request->validated('search'), $request->safe()->only(['month', 'type']));
    }

    private function store(string $route, ?string $term, array $filters = []): RedirectResponse
    {
        session()->put('filters.'.$route, $term);

        return redirect()->route($route, $filters + ['filtered' => filled($term) ? 1 : null]);
    }
}
