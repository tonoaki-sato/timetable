@props([
    'image',
    'alt',
    'caption',
    'windowTitle' => '',
    'variant' => 'desktop',
])
@php
    $assetUrl = asset('images/manual/'.$image);
@endphp
@if($variant === 'mobile')
    <div class="w-72 bg-slate-900 p-3 rounded-[40px] shadow-2xl border-4 border-slate-700 shrink-0 mx-auto md:mx-0">
        <div class="w-24 h-3 bg-slate-800 rounded-full mx-auto mb-3"></div>
        <div class="rounded-[28px] overflow-hidden border border-slate-700 bg-white shadow-inner">
            <img src="{{ $assetUrl }}"
                alt="{{ $alt }}"
                loading="lazy"
                data-modal-image
                data-caption="{{ $caption }}"
                class="w-full cursor-zoom-in hover:opacity-95 transition">
        </div>
        <div class="text-center text-[10px] text-slate-400 mt-2 font-mono">{{ $windowTitle !== '' ? $windowTitle : 'スマホ表示 (390px相当) / タップで拡大' }}</div>
    </div>
@else
    <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-sm bg-slate-900">
        <div class="bg-slate-800 px-4 py-2 border-b border-slate-700 flex items-center justify-between gap-2 text-xs">
            <span class="flex items-center space-x-2 text-slate-300 font-mono min-w-0">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block shrink-0"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-yellow-500 inline-block shrink-0"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-green-500 inline-block shrink-0"></span>
                <span class="ml-2 truncate">{{ $windowTitle !== '' ? $windowTitle : $caption }}</span>
            </span>
            <span class="text-[10px] text-slate-400 shrink-0">クリックで拡大</span>
        </div>
        <div class="p-2 sm:p-3 bg-slate-950/40">
            <img src="{{ $assetUrl }}"
                alt="{{ $alt }}"
                loading="lazy"
                data-modal-image
                data-caption="{{ $caption }}"
                class="w-full rounded-xl border border-slate-700/80 shadow-md cursor-zoom-in hover:opacity-95 transition">
        </div>
    </div>
@endif
