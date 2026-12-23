@props([
    'tasks',
    'emptyMessage' => '表示条件に一致するタスクはありません。',
])

@if($tasks->isEmpty())
    <div class="px-4 py-6 text-center text-xs text-slate-400">
        {{ $emptyMessage }}
    </div>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-xs">
            <thead class="bg-slate-50/60 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-2 text-left w-48">日時</th>
                    <th scope="col" class="px-4 py-2 text-left">タスク名・場所・作業内容</th>
                    <th scope="col" class="px-3 py-2 text-center w-28">目安人数</th>
                    <th scope="col" class="px-4 py-2 text-right w-36">操作</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @foreach($tasks as $task)
                    @php
                        $presenter = $task->presenter();
                        $payload = $presenter->toModalPayload();
                        $peopleLabel = $presenter->requiredPeopleLabel();
                    @endphp
                    <tr id="task-{{ $task->id }}"
                        class="js-task-row transition hover:bg-slate-50/80 {{ $task->is_critical ? 'bg-rose-50/30' : '' }}"
                        data-task-id="{{ $task->id }}"
                        data-group-id="{{ $task->task_group_id }}"
                        data-start-at="{{ $task->start_at?->format('Y-m-d\TH:i') ?? '' }}"
                        data-task-payload='@json($payload, JSON_UNESCAPED_UNICODE)'>
                        <td class="px-4 py-2.5 align-top whitespace-nowrap">
                            <div class="font-mono font-bold text-slate-800">
                                {{ $presenter->dateTimeRange() }}
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                @if($task->isMultiDay())
                                    <span class="inline-flex items-center rounded bg-purple-50 px-1.5 py-0.5 text-[10px] font-bold text-purple-700 border border-purple-200">
                                        日跨ぎ
                                    </span>
                                @endif
                                @if($task->isRoutine())
                                    <span class="inline-flex items-center rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 border border-sky-200">
                                        🔄 定常
                                    </span>
                                @endif
                                @if($task->is_critical)
                                    <span class="inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200">
                                        🚨 最優先
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-2.5 align-top">
                            <button type="button"
                                    class="js-open-task-detail text-left text-xs font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer">
                                {{ $task->title }}
                            </button>
                            @if($task->location)
                                <div class="mt-0.5 text-[11px] text-slate-600">
                                    📍 {{ $task->location }}
                                </div>
                            @endif
                            @if($task->content)
                                <p class="mt-0.5 line-clamp-2 text-[11px] text-slate-500">
                                    {{ $task->content }}
                                </p>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 align-top text-center whitespace-nowrap">
                            @if($peopleLabel !== null)
                                <span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700">
                                    <span>👥</span>
                                    <span>{{ $peopleLabel }}</span>
                                </span>
                            @else
                                <span class="text-slate-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 align-top text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @can('update', $task)
                                    <button type="button"
                                            class="js-open-task-edit inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                        <span>✏️</span>
                                        <span>編集</span>
                                    </button>
                                @endcan
                                @can('delete', $task)
                                    <form method="POST"
                                          action="{{ route('tasks.destroy', $task) }}"
                                          class="js-task-delete-form inline"
                                          data-task-title="{{ $task->title }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                            <span>🗑️</span>
                                            <span>削除</span>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
