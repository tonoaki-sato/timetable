<div class="task-card">
    @if(!empty($showSectionBadge) && $task->taskGroup?->section)
        <div class="task-source-section-badge">【{{ $task->taskGroup->section->name }}】</div>
    @elseif($task->taskGroup && $task->taskGroup->section && $task->taskGroup->name !== $task->taskGroup->section->name)
        <div class="task-source-section-badge">［{{ $task->taskGroup->name }}］</div>
    @endif

    @if($isParallel)
        <div class="task-time-badge">{{ isset($timetable) && $timetable->target_date ? $task->presenter()->timeRangeForDate($timetable->target_date) : $task->presenter()->timeRange() }}</div>
    @endif

    <!-- タイトル ＋ 種別 ＋ 目安人数 -->
    <div class="task-header">
        <span class="task-title">[{{ $task->presenter()->taskTypeShortLabel() }}] {{ $task->title }}</span>
        @if($peopleLabel = $task->presenter()->requiredPeopleLabel())
            <span class="task-people">({{ $peopleLabel }})</span>
        @endif
    </div>

    <!-- 作業内容（箇条書き等） -->
    @if($task->content)
        <div class="task-content">{{ $task->content }}</div>
    @endif

    <!-- 場所（赤ピン付き） -->
    @if($task->location)
        <div class="task-location-row">
            <span class="location-pin-icon">
                <svg width="7" height="9" viewBox="0 0 24 24" fill="#ef4444" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                </svg>
            </span>
            <span>{{ $task->location }}</span>
        </div>
    @endif
</div>
