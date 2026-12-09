<?php

namespace App\DTOs;

readonly class VendorFilterDTO
{
    public const int PER_PAGE = 50;

    public function __construct(
        public ?string $search = null,
        public ?string $memberType = null,
        public ?string $contactMethod = null,
        public ?string $sort = null,
        public ?string $direction = null,
        public int $perPage = self::PER_PAGE,
    ) {}

    /**
     * リクエスト等の配列データからインスタンスを生成
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            search: isset($data['search']) && $data['search'] !== '' ? trim((string) $data['search']) : null,
            memberType: isset($data['member_type']) && $data['member_type'] !== '' ? (string) $data['member_type'] : null,
            contactMethod: isset($data['contact_method']) && $data['contact_method'] !== '' ? (string) $data['contact_method'] : null,
            sort: isset($data['sort']) && $data['sort'] !== '' ? (string) $data['sort'] : null,
            direction: isset($data['direction']) && $data['direction'] !== '' ? (string) $data['direction'] : null,
            perPage: self::PER_PAGE,
        );
    }
}
