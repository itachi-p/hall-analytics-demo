@extends('layouts.app')

@section('title', '再プレイ登録')

@section('content')
    <h1 class="text-xl font-bold mb-4">再プレイ登録</h1>

    @if (session('replaySuccess'))
        @php $success = session('replaySuccess'); @endphp
        <div class="bg-green-50 border border-green-300 text-green-800 rounded-lg p-4 mb-6">
            <p class="font-semibold mb-1">再プレイを受け付けました</p>
            <p class="text-sm">{{ $success['memberName'] }} 様（{{ $success['storeName'] }}）</p>
            <ul class="text-sm mt-2 space-y-1">
                <li>要求玉数: {{ number_format($success['requestedBalls']) }} 玉</li>
                <li>手数料控除: {{ number_format($success['feeBalls']) }} 玉</li>
                <li class="font-semibold">払出玉数（手数料控除後にお渡しする玉数）: {{ number_format($success['paidOutBalls']) }} 玉</li>
                <li class="font-semibold">控除後の貯玉残高（{{ $success['storeName'] }}）: {{ number_format($success['remainingBallSavingBalance']) }} 玉</li>
            </ul>
        </div>
    @endif

    @if (session('replayError'))
        <div class="bg-red-50 border border-red-300 text-red-800 rounded-lg p-4 mb-6">
            <p class="font-semibold mb-1">再プレイできません</p>
            <p class="text-sm">{{ session('replayError') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-red-50 border border-red-300 text-red-800 rounded-lg p-4 mb-6">
            <p class="font-semibold mb-1">入力内容を確認してください</p>
            <ul class="text-sm list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('replay.store') }}" class="bg-white rounded-lg shadow p-6 mb-8 space-y-4 max-w-xl">
        @csrf

        <div>
            <label for="member_id" class="block text-sm text-slate-600 mb-1">会員</label>
            <select name="member_id" id="member_id" class="w-full border border-slate-300 rounded-md px-3 py-2 text-sm">
                <option value="">選択してください</option>
                @foreach ($members as $member)
                    <option value="{{ $member->id }}" @selected((int) old('member_id') === $member->id)>
                        {{ $member->member_number }} - {{ $member->name }}（所属: {{ $member->store->name }}）
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="store_id" class="block text-sm text-slate-600 mb-1">引き出し先店舗</label>
            <select name="store_id" id="store_id" class="w-full border border-slate-300 rounded-md px-3 py-2 text-sm">
                <option value="">選択してください</option>
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}" @selected((int) old('store_id') === $store->id)>
                        {{ $store->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="requested_balls" class="block text-sm text-slate-600 mb-1">要求玉数</label>
            <input type="number" name="requested_balls" id="requested_balls" min="1" value="{{ old('requested_balls') }}"
                   class="w-full border border-slate-300 rounded-md px-3 py-2 text-sm">
        </div>

        <button type="submit" class="bg-slate-900 text-white text-sm font-semibold px-4 py-2 rounded-md hover:bg-slate-700">
            再プレイを実行
        </button>
    </form>

    <div class="max-w-xl">
        <h2 class="text-sm font-semibold text-slate-600 mb-2">適用されるルール（店舗別）</h2>
        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">店舗</th>
                        <th class="px-3 py-2 text-right">再プレイ手数料率</th>
                        <th class="px-3 py-2 text-right">1日あたり上限</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stores as $store)
                        <tr class="border-t border-slate-100">
                            <td class="px-3 py-2">{{ $store->name }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($store->replay_fee_rate * 100, 1) }}%</td>
                            <td class="px-3 py-2 text-right">{{ number_format($store->daily_replay_limit) }} 玉</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
