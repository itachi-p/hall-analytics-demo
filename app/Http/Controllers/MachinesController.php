<?php

namespace App\Http\Controllers;

use App\QueryObjects\MachineSummaryQuery;
use Illuminate\View\View;

final class MachinesController extends Controller
{
    private const int SUMMARY_DAYS = 14;

    public function index(MachineSummaryQuery $query): View
    {
        return view('machines.index', [
            'rows' => $query->forLastDays(self::SUMMARY_DAYS),
            'days' => self::SUMMARY_DAYS,
        ]);
    }
}
