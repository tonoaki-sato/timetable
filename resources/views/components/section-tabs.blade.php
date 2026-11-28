@props([
    'tabs' => [],
    'active' => '',
    'label' => 'セクション切り替え',
    'meta' => null,
])
@if($tabs !== [])
    <nav aria-label="{{ $label }}"
        class="bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 shadow-2xs flex flex-wrap items-center justify-between gap-2 print:hidden">
        <div class="flex flex-wrap items-center gap-1">
            @foreach($tabs as $tab)
                @php
                    $isActive = $active === $tab['key'];
                @endphp
                <a href="{{ $tab['url'] }}"
                    @if($isActive) aria-current="page" @endif
                    class="px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 {{ $isActive ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    @if(! empty($tab['icon']))
                        <span>{{ $tab['icon'] }}</span>
                    @endif
                    <span>{{ $tab['label'] }}</span>
                    @if(isset($tab['badge']) && $tab['badge'] !== null && $tab['badge'] !== '')
                        <span class="ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] font-bold font-mono {{ $isActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $tab['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        @if(filled($meta))
            <div class="hidden sm:flex items-center text-[11px] text-slate-500 font-mono shrink-0">
                {{ $meta }}
            </div>
        @endif
    </nav>
@endif
