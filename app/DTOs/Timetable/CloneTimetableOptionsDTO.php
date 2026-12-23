<?php

namespace App\DTOs\Timetable;

readonly class CloneTimetableOptionsDTO
{
    public function __construct(
        public int $sourceTimetableId,
        public bool $copyTasks = true,
    ) {}

    /**
     * バリデーション済み入力配列から複製オプションDTOを生成
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            sourceTimetableId: (int) $validated['source_timetable_id'],
            copyTasks: (bool) ($validated['copy_tasks'] ?? true),
        );
    }
}
