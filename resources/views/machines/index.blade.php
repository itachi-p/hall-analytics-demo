@extends('layouts.app')

@section('title', '機種別集計')

@section('content')
    <h1 class="text-xl font-bold mb-1">機種別集計</h1>
    <p class="text-sm text-slate-500 mb-4">直近{{ $days }}日間の集計です。</p>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2 text-left">機種名</th>
                    <th class="px-3 py-2 text-right">台数</th>
                    <th class="px-3 py-2 text-right">平均アウト（稼働指標）</th>
                    <th class="px-3 py-2 text-right">平均出玉率</th>
                    <th class="px-3 py-2 text-right">合計差玉</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php $isLoss = $row->averagePayoutRate !== null && $row->averagePayoutRate > 100; @endphp
                    <tr class="border-t border-slate-100 {{ $isLoss ? 'bg-red-50' : '' }}">
                        <td class="px-3 py-2">{{ $row->modelName }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format($row->machineCount) }} 台</td>
                        <td class="px-3 py-2 text-right">{{ number_format($row->averageOutBalls, 0) }} 玉</td>
                        <td class="px-3 py-2 text-right {{ $isLoss ? 'text-red-700 font-semibold' : '' }}">
                            {{ $row->averagePayoutRate !== null ? number_format($row->averagePayoutRate, 1).'%' : '—' }}
                        </td>
                        <td class="px-3 py-2 text-right {{ $row->totalBallDifference < 0 ? 'text-red-600' : '' }}">
                            {{ number_format($row->totalBallDifference) }} 玉
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-6 text-center text-slate-500">該当するデータがありません。</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
