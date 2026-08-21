@extends('layouts.app')

@section('title', '台別日次成績一覧')

@section('content')
    <h1 class="text-xl font-bold mb-4">台別日次成績一覧</h1>

    @if (session('hallImportResult'))
        @php $importResult = session('hallImportResult'); @endphp
        <div class="bg-blue-50 border border-blue-300 text-blue-900 rounded-lg p-4 mb-6">
            <p class="font-semibold mb-1">基幹システムからのデータ取込（シミュレーション）が完了しました</p>
            <ul class="text-sm mt-1 space-y-0.5">
                <li>取込件数: {{ number_format($importResult['importedCount']) }} 件</li>
                <li>スキップ件数（変更なし）: {{ number_format($importResult['skippedCount']) }} 件</li>
                <li>エラー件数: {{ number_format($importResult['errorCount']) }} 件</li>
            </ul>
            @if (! empty($importResult['errors']))
                <ul class="text-sm mt-2 space-y-0.5 text-blue-800">
                    @foreach ($importResult['errors'] as $error)
                        <li>・{{ $error['label'] }}: {{ $error['reason'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="bg-white rounded-lg shadow p-4 mb-6 flex flex-wrap items-center gap-4">
        <form method="POST" action="{{ route('results.hall-import-simulation') }}">
            @csrf
            <button type="submit" class="bg-indigo-600 text-white text-sm font-semibold px-4 py-2 rounded-md hover:bg-indigo-500">
                基幹システムからデータ取込<br>（シミュレーション）
            </button>
        </form>
        <p class="text-xs text-slate-500 max-w-md">
            ※ これはデモ用のシミュレーションです。実案件では基幹システム(C#)が出力したファイルを
            <code class="bg-slate-100 px-1 rounded">php artisan hall:import</code> で取り込む想定です。
        </p>
    </div>

    <form method="GET" action="{{ route('results.index') }}" class="bg-white rounded-lg shadow p-4 mb-6 flex flex-wrap items-end gap-4">
        <div>
            <label for="date" class="block text-sm text-slate-600 mb-1">営業日</label>
            <select name="date" id="date" class="border border-slate-300 rounded-md px-3 py-2 text-sm">
                @forelse ($availableDates as $date)
                    <option value="{{ $date }}" @selected($date === $businessDate)>{{ $date }}</option>
                @empty
                    <option value="">データなし</option>
                @endforelse
            </select>
        </div>

        <div>
            <label for="island" class="block text-sm text-slate-600 mb-1">島番号</label>
            <select name="island" id="island" class="border border-slate-300 rounded-md px-3 py-2 text-sm">
                <option value="" @selected($island === null)>すべて</option>
                @foreach ($islands as $islandOption)
                    <option value="{{ $islandOption }}" @selected($island === $islandOption)>{{ $islandOption }}島</option>
                @endforeach
            </select>
        </div>

        <input type="hidden" name="sort" value="{{ request()->query('sort', 'ball_difference') }}">
        <input type="hidden" name="direction" value="{{ $direction }}">

        <button type="submit" class="bg-slate-900 text-white text-sm font-semibold px-4 py-2 rounded-md hover:bg-slate-700">
            絞り込む
        </button>
    </form>

    @if ($businessDate === null)
        <p class="text-slate-500">表示できるデータがありません。</p>
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-slate-500 mb-1">総アウト</p>
                <p class="text-lg font-bold">{{ number_format($summary->totalOutBalls) }} 玉</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-slate-500 mb-1">総差玉</p>
                <p class="text-lg font-bold {{ $summary->totalBallDifference < 0 ? 'text-red-600' : '' }}">
                    {{ number_format($summary->totalBallDifference) }} 玉
                </p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-slate-500 mb-1">全体出玉率</p>
                <p class="text-lg font-bold {{ $summary->overallPayoutRate !== null && $summary->overallPayoutRate > 100 ? 'text-red-600' : '' }}">
                    {{ $summary->overallPayoutRate !== null ? number_format($summary->overallPayoutRate, 1).'%' : '—' }}
                </p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-slate-500 mb-1">稼働台数</p>
                <p class="text-lg font-bold">{{ number_format($summary->operatingMachineCount) }} 台</p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">台番号</th>
                        <th class="px-3 py-2 text-left">島</th>
                        <th class="px-3 py-2 text-left">機種名</th>
                        <th class="px-3 py-2 text-right">アウト</th>
                        <th class="px-3 py-2 text-right">セーフ</th>
                        <th class="px-3 py-2 text-right">
                            <a href="{{ route('results.index', array_merge(request()->query(), ['sort' => 'ball_difference', 'direction' => $direction === 'desc' ? 'asc' : 'desc'])) }}"
                               class="inline-flex items-center gap-1 hover:underline">
                                差玉 <span class="text-slate-400">{{ $direction === 'desc' ? '▼' : '▲' }}</span>
                            </a>
                        </th>
                        <th class="px-3 py-2 text-right">出玉率</th>
                        <th class="px-3 py-2 text-right">台売上</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php $isLoss = $row->payoutRate !== null && $row->payoutRate > 100; @endphp
                        <tr class="border-t border-slate-100 {{ $isLoss ? 'bg-red-50' : '' }}">
                            <td class="px-3 py-2">{{ $row->machineNumber }}</td>
                            <td class="px-3 py-2">{{ $row->islandNumber }}</td>
                            <td class="px-3 py-2">{{ $row->modelName }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($row->outBalls) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($row->safeBalls) }}</td>
                            <td class="px-3 py-2 text-right {{ $row->ballDifference < 0 ? 'text-red-600' : '' }}">
                                {{ number_format($row->ballDifference) }}
                            </td>
                            <td class="px-3 py-2 text-right {{ $isLoss ? 'text-red-700 font-semibold' : '' }}">
                                {{ $row->payoutRate !== null ? number_format($row->payoutRate, 1).'%' : '—' }}
                            </td>
                            <td class="px-3 py-2 text-right">{{ number_format($row->salesAmount) }} 円</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-6 text-center text-slate-500">該当するデータがありません。</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
