<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\View\View;

final class MembersController extends Controller
{
    public function index(): View
    {
        $members = Member::query()
            ->withBalances()
            ->orderBy('member_number')
            ->get();

        return view('members.index', [
            'members' => $members,
        ]);
    }
}
