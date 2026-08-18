@extends('layouts.app')

@section('title', '会員一覧')

@section('content')
    <h1 class="text-xl font-bold mb-1">会員一覧</h1>
    <p class="text-sm text-slate-500 mb-4">
        貯玉（店舗スコープ：貯めた店舗でのみ利用可）とポイント（法人スコープ：系列店舗横断で利用可）は別物のため、列を分けて表示しています。
    </p>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2 text-left">会員番号</th>
                    <th class="px-3 py-2 text-left">氏名</th>
                    <th class="px-3 py-2 text-left">所属店舗</th>
                    <th class="px-3 py-2 text-right bg-sky-50">貯玉残高<span class="block text-[10px] font-normal text-slate-400">(店舗スコープ)</span></th>
                    <th class="px-3 py-2 text-right bg-amber-50">ポイント残高<span class="block text-[10px] font-normal text-slate-400">(法人スコープ)</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($members as $member)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-2">{{ $member->member_number }}</td>
                        <td class="px-3 py-2">{{ $member->name }}</td>
                        <td class="px-3 py-2">{{ $member->store->name }}</td>
                        <td class="px-3 py-2 text-right bg-sky-50/50">{{ number_format($member->ball_saving_balance ?? 0) }} 玉</td>
                        <td class="px-3 py-2 text-right bg-amber-50/50">{{ number_format($member->pointBalance()) }} pt</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-6 text-center text-slate-500">会員が登録されていません。</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
