<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function about(StatsService $stats): View
    {
        return view('pages.about', [
            'stats' => $stats->get(),
            'directions' => Direction::query()->withCount('publishedEvents')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
