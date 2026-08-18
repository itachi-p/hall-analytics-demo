<?php

namespace App\Http\Controllers;

use App\Models\DailyResult;
use App\Models\Machine;
use App\QueryObjects\DailyResultsQuery;
use App\QueryObjects\DailyResultsSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ResultsController extends Controller
{
    public function index(Request $request, DailyResultsQuery $query): View
    {
        $businessDate = $request->query('date') ?: DailyResult::latestBusinessDate();
        $island = $request->filled('island') ? (int) $request->query('island') : null;
        $sort = $request->query('sort', 'ball_difference');
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $rows = $businessDate !== null
            ? $query->forDate($businessDate, $island, $sort, $direction)
            : collect();

        return view('results.index', [
            'rows' => $rows,
            'summary' => DailyResultsSummary::fromRows($rows),
            'businessDate' => $businessDate,
            'island' => $island,
            'direction' => $direction,
            'availableDates' => DailyResult::businessDates(),
            'islands' => Machine::islandNumbers(),
        ]);
    }
}
