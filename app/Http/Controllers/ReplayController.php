<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReplayRequest;
use App\Models\BallSaving;
use App\Models\Member;
use App\Models\ReplayTransaction;
use App\Models\Store;
use App\Services\Replay\Exceptions\DailyReplayLimitExceededException;
use App\Services\Replay\Exceptions\InsufficientBallSavingsException;
use App\Services\Replay\Exceptions\ReplayLimitExceededException;
use App\Services\Replay\Exceptions\StoreMismatchException;
use App\Services\ReplayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class ReplayController extends Controller
{
    public function create(): View
    {
        return view('replay.create', [
            'members' => Member::query()->with('store')->orderBy('member_number')->get(),
            'stores' => Store::query()->orderBy('name')->get(),
        ]);
    }

    public function store(ReplayRequest $request, ReplayService $service): RedirectResponse
    {
        $member = Member::findOrFail($request->integer('member_id'));
        $store = Store::findOrFail($request->integer('store_id'));
        $requestedBalls = $request->integer('requested_balls');
        $businessDate = now()->toDateString();

        $ballSaving = BallSaving::query()->firstOrCreate(
            ['member_id' => $member->id, 'store_id' => $store->id],
            ['balance' => 0],
        );

        $todayReplayTotal = (int) ReplayTransaction::query()
            ->where('member_id', $member->id)
            ->where('store_id', $store->id)
            ->where('business_date', $businessDate)
            ->sum('requested_balls');

        try {
            $result = $service->replay(
                member: [
                    'id' => $member->id,
                    'store_id' => $member->store_id,
                    'ball_saving_balance' => $ballSaving->balance,
                    'today_replay_total' => $todayReplayTotal,
                ],
                store: [
                    'id' => $store->id,
                    'replay_fee_rate' => (float) $store->replay_fee_rate,
                    'daily_replay_limit' => $store->daily_replay_limit,
                ],
                requestedBalls: $requestedBalls,
            );
        } catch (StoreMismatchException) {
            return back()->withInput()->with('replayError', '他店舗の貯玉は使用できません（会員の所属店舗と引き出し先店舗が異なります）。');
        } catch (InsufficientBallSavingsException) {
            return back()->withInput()->with('replayError', "貯玉残高が不足しています（現在の残高: {$ballSaving->balance}玉）。");
        } catch (ReplayLimitExceededException) {
            return back()->withInput()->with('replayError', "要求玉数が店舗の1回あたり上限（{$store->daily_replay_limit}玉）を超えています。");
        } catch (DailyReplayLimitExceededException) {
            return back()->withInput()->with('replayError', "本日の再プレイ累計（{$todayReplayTotal}玉）と合わせると店舗の1日あたり上限（{$store->daily_replay_limit}玉）を超えます。");
        }

        DB::transaction(function () use ($ballSaving, $member, $store, $businessDate, $result): void {
            $ballSaving->decrement('balance', $result->balanceDeduction);

            ReplayTransaction::create([
                'member_id' => $member->id,
                'store_id' => $store->id,
                'business_date' => $businessDate,
                'requested_balls' => $result->requestedBalls,
                'fee_balls' => $result->feeBalls,
                'paid_out_balls' => $result->paidOutBalls,
            ]);
        });

        return redirect()->route('replay.create')->with('replaySuccess', [
            'memberName' => $member->name,
            'storeName' => $store->name,
            'requestedBalls' => $result->requestedBalls,
            'feeBalls' => $result->feeBalls,
            'paidOutBalls' => $result->paidOutBalls,
            'remainingBallSavingBalance' => $ballSaving->refresh()->balance,
        ]);
    }
}
