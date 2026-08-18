<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ホール分析デモ')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen">
    <header class="bg-slate-900 text-white">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between flex-wrap gap-2">
            <span class="font-bold text-lg tracking-wide">ホール分析デモ</span>
            <nav class="flex gap-1 text-sm">
                @php
                    $navItems = [
                        'results.index' => ['label' => '成績一覧', 'href' => route('results.index')],
                        'machines.index' => ['label' => '機種別集計', 'href' => route('machines.index')],
                        'members.index' => ['label' => '会員一覧', 'href' => route('members.index')],
                        'replay.create' => ['label' => '再プレイ登録', 'href' => route('replay.create')],
                    ];
                @endphp
                @foreach ($navItems as $routeName => $item)
                    <a href="{{ $item['href'] }}"
                       class="px-3 py-2 rounded-md {{ request()->routeIs($routeName) ? 'bg-white text-slate-900 font-semibold' : 'text-slate-200 hover:bg-slate-700' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-6">
        @yield('content')
    </main>
</body>
</html>
