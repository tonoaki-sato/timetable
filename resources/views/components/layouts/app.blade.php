@props(['title' => 'まつり総合管理システム 2026'])
<!DOCTYPE html>
<html lang="ja" class="h-full bg-slate-50 text-slate-800">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - まつり総合管理システム</title>
    <x-head-meta />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-full flex flex-col font-sans antialiased bg-slate-100/70 pb-16 md:pb-0 print:pb-0 print:bg-white">

    <!-- 上部グローバルコンテキストバー -->
    @include('components.layouts.partials.topbar')

    <!-- 2ペイン本体（左スリムサイドバー + メインコンテンツ） -->
    <div class="flex-1 flex min-w-0">
        @auth
            @include('components.layouts.partials.sidebar')
        @endauth

        <div class="flex-1 min-w-0 flex flex-col">
            @include('components.layouts.partials.flash-messages')

            <!-- メインコンテンツスロット -->
            <main class="flex-1 min-w-0">
                {{ $slot }}
            </main>

            <!-- フッター (スリム統一) -->
            <footer class="bg-white border-t border-slate-200 mt-8 py-4 text-center text-xs text-slate-500 print:hidden">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <p>© {{ now()->year }} まつり実行委員会 運行本部</p>
                </div>
            </footer>
        </div>
    </div>

    @include('components.layouts.partials.global-modals')

</body>

</html>
