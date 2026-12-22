<?php

namespace App\DTOs\Task;

use Carbon\Carbon;

readonly class CreateCommonTaskDTO
{
    /**
     * @param  list<int>  $taskGroupIds
     */
    public function __construct(
        public array $taskGroupIds,
        public string $taskType,
        public string $title,
        public Carbon $startAt,
        public Carbon $endAt,
        public bool $isCritical,
        public ?string $location,
        public ?string $content,
    ) {}

    /**
     * タスク作成用の共通属性配列へ変換する
     *
     * @return array{
     *     task_type: string,
     *     title: string,
     *     start_at: Carbon,
     *     end_at: Carbon,
     *     is_critical: bool,
     *     location: ?string,
     *     content: ?string
     * }
     */
    public function toTaskAttributes(): array
    {
        return [
            'task_type' => $this->taskType,
            'title' => $this->title,
            'start_at' => $this->startAt,
            'end_at' => $this->endAt,
            'is_critical' => $this->isCritical,
            'location' => $this->location,
            'content' => $this->content,
        ];
    }
}
