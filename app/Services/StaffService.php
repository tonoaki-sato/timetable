<?php

namespace App\Services;

use App\DTOs\Staff\StaffQrDataDTO;
use App\Enums\StaffAttribute;
use App\Models\FestivalEdition;
use App\Models\Staff;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Support\StaffNameNormalizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffService
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected QRCodeService $qrCodeService,
    ) {}

    /**
     * IDによるスタッフ取得
     */
    public function findById(int $id): ?Staff
    {
        return $this->staffRepository->findById($id);
    }

    /**
     * スタッフ総数を取得
     */
    public function getTotalCount(): int
    {
        return $this->staffRepository->getTotalCount();
    }

    /**
     * QRコードモーダル表示・再発行用のデータを構築して取得
     */
    public function getQrModalData(Staff $staff): StaffQrDataDTO
    {
        $presenter = $staff->presenter();
        $shiftUrl = $presenter->myShiftUrl();

        return new StaffQrDataDTO(
            staffId: $staff->id,
            name: $staff->name,
            kana: $staff->kana,
            staffAttributeLabel: $presenter->attributeLabel(),
            staffAttributeBadgeClasses: $presenter->attributeBadgeClasses(),
            isActive: (bool) $staff->is_active,
            isReissued: (bool) $staff->is_reissued,
            reissueCount: (int) $staff->reissue_count,
            tokenReissuedAt: $staff->token_reissued_at?->format('Y/m/d H:i'),
            reissueStatusLabel: $presenter->reissueStatusLabel(),
            shiftUrl: $shiftUrl,
            qrDataUri: $this->qrCodeService->generatePngDataUri($shiftUrl, 220),
            printCardUrl: route('staff.print-card', $staff),
            regenerateTokenUrl: route('staff.regenerate-token', $staff),
        );
    }

    /**
     * スタッフ一覧画面データの取得（全件表示・非同期絞り込み用メタデータ含む）
     *
     * @return array{
     *     staffMembers: Collection<int, Staff>,
     *     search: ?string,
     *     status: ?string,
     *     staffAttribute: ?string,
     *     sort: ?string,
     *     direction: ?string,
     *     staffAttributeOptions: array<string, string>,
     *     staffAttributeFilterOptions: array<string, string>,
     *     attributeCounts: array<string, int>,
     *     statusCounts: array<string, int>
     * }
     */
    public function getIndexViewData(
        ?string $search = null,
        ?string $status = null,
        ?string $staffAttribute = null,
        ?string $sort = null,
        ?string $direction = null,
    ): array {
        $staffMembers = $this->staffRepository->getAllSorted($sort, $direction);

        $attributeCounts = [
            'all' => $staffMembers->count(),
            StaffAttribute::FILTER_EXECUTIVE_GROUP => $staffMembers->filter(
                static fn (Staff $staff): bool => $staff->isExecutiveGroup()
            )->count(),
        ];

        foreach (StaffAttribute::cases() as $case) {
            $attributeCounts[$case->value] = $staffMembers->filter(
                static fn (Staff $staff): bool => $staff->staff_attribute_enum === $case
            )->count();
        }

        $activeCount = $staffMembers->where('is_active', true)->count();
        $inactiveCount = $staffMembers->count() - $activeCount;

        return [
            'staffMembers' => $staffMembers,
            'search' => $search,
            'status' => $status,
            'staffAttribute' => $staffAttribute,
            'sort' => $sort,
            'direction' => $direction,
            'staffAttributeOptions' => StaffAttribute::options(),
            'staffAttributeFilterOptions' => StaffAttribute::filterOptions(),
            'attributeCounts' => $attributeCounts,
            'statusCounts' => [
                'all' => $staffMembers->count(),
                '1' => $activeCount,
                '0' => $inactiveCount,
            ],
        ];
    }

    /**
     * 絞り込み・ソート済みのスタッフ一覧を取得（非同期JSONレスポンス用）
     *
     * @return Collection<int, Staff>
     */
    public function getFilteredStaff(
        ?string $search = null,
        ?string $status = null,
        ?string $staffAttribute = null,
        ?string $sort = null,
        ?string $direction = null,
    ): Collection {
        $statusBool = $this->parseStatusFilter($status);

        return $this->staffRepository->getFiltered(
            search: $search,
            status: $statusBool,
            staffAttribute: $staffAttribute,
            sort: $sort ?? 'name',
            direction: $direction ?? 'asc',
        );
    }

    /**
     * スタッフ一覧PDF用の表示データを構築
     *
     * @return array{
     *     title: string,
     *     pages: SupportCollection<int, array{left: SupportCollection<int, Staff>, right: SupportCollection<int, Staff>, rowCount: int}>,
     *     totalCount: int,
     *     filterText: string,
     *     generatedAt: string
     * }
     */
    public function getPdfViewData(
        ?string $search = null,
        ?string $status = null,
        ?string $staffAttribute = null,
        ?int $festivalEditionId = null,
    ): array {
        $statusBool = $this->parseStatusFilter($status);

        $staffs = $this->staffRepository->getFiltered(
            search: $search,
            status: $statusBool,
            staffAttribute: $staffAttribute,
            festivalEditionId: $festivalEditionId,
        );

        // 1ページあたり最大60名（30行×2段組）でページ分割し、各ページ内で左右列に均等バランス配置
        $maxRowsPerColumn = 30;
        $maxPerPage = $maxRowsPerColumn * 2;
        $pages = $staffs->chunk($maxPerPage)->map(function ($pageStaffs) {
            $count = $pageStaffs->count();
            $half = (int) ceil($count / 2);

            return [
                'left' => $pageStaffs->slice(0, $half)->values(),
                'right' => $pageStaffs->slice($half)->values(),
                'rowCount' => $half,
            ];
        });

        $filterDescriptions = [];
        if ($festivalEditionId !== null) {
            $edition = FestivalEdition::find($festivalEditionId);
            if ($edition !== null) {
                $filterDescriptions[] = "対象回次: {$edition->name} 配置スタッフ";
            }
        }
        if ($search !== null && $search !== '') {
            $filterDescriptions[] = "検索: 「{$search}」";
        }
        if ($status === '1') {
            $filterDescriptions[] = '状態: 稼働可能';
        } elseif ($status === '0') {
            $filterDescriptions[] = '状態: 停止中';
        }
        if ($staffAttribute === StaffAttribute::FILTER_EXECUTIVE_GROUP) {
            $filterDescriptions[] = '属性: 幹事・幹事会';
        } elseif ($staffAttribute !== null && ($attrEnum = StaffAttribute::tryFrom($staffAttribute)) !== null) {
            $filterDescriptions[] = "属性: {$attrEnum->label()}";
        }

        return [
            'title' => 'スタッフ一覧',
            'pages' => $pages,
            'totalCount' => $staffs->count(),
            'filterText' => ! empty($filterDescriptions) ? implode(' ｜ ', $filterDescriptions) : '全スタッフ',
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }

    /**
     * スタッフ新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createStaff(array $data): Staff
    {
        $data['name'] = StaffNameNormalizer::formatName((string) $data['name']);
        $data['kana'] = StaffNameNormalizer::formatKana(isset($data['kana']) ? (string) $data['kana'] : null);
        $data['is_active'] = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $data['staff_attribute'] = (isset($data['staff_attribute']) && $data['staff_attribute'] !== '')
            ? $data['staff_attribute']
            : StaffAttribute::General->value;

        return $this->staffRepository->create($data);
    }

    /**
     * スタッフ情報更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStaff(Staff $staff, array $data): bool
    {
        if (isset($data['name'])) {
            $data['name'] = StaffNameNormalizer::formatName((string) $data['name']);
        }
        if (array_key_exists('kana', $data)) {
            $data['kana'] = StaffNameNormalizer::formatKana($data['kana'] !== null ? (string) $data['kana'] : null);
        }
        $data['is_active'] = isset($data['is_active']) ? (bool) $data['is_active'] : false;
        if (! isset($data['staff_attribute']) || $data['staff_attribute'] === '') {
            unset($data['staff_attribute']);
        }

        return $this->staffRepository->update($staff, $data);
    }

    /**
     * スタッフ削除（個人持込機材の所有者として参照されている場合は保護）
     *
     * @throws ValidationException
     */
    public function deleteStaff(Staff $staff): bool
    {
        if ($staff->ownedEquipments()->exists()) {
            throw ValidationException::withMessages([
                'staff' => ['このスタッフは個人持込機材の所有者として登録されているため削除できません。先に機材の所有者を変更してください。'],
            ]);
        }

        return $this->staffRepository->delete($staff);
    }

    /**
     * セルフ登録時の重複疑い判定（既存スタッフの氏名・フリガナと正規化比較）
     */
    public function hasDuplicateSuspectForSelfJoin(string $name, string $kana): bool
    {
        return $this->staffRepository->hasPotentialDuplicate($name, $kana);
    }

    /**
     * スタッフ本人によるセルフ登録（表記ゆれ整形）
     *
     * @param  array<string, mixed>  $data
     */
    public function registerSelfStaff(array $data): Staff
    {
        $attributes = [
            'name' => StaffNameNormalizer::formatName((string) $data['name']),
            'kana' => StaffNameNormalizer::formatKana((string) $data['kana']),
            'staff_attribute' => StaffAttribute::General->value,
            'registered_via' => 'self',
            'is_active' => true,
        ];

        return $this->staffRepository->create($attributes);
    }

    /**
     * トークンによるスタッフ特定および最終確認日時の更新
     */
    public function getStaffByToken(string $token): ?Staff
    {
        $staff = $this->staffRepository->findByAccessToken($token);

        if ($staff && ($staff->last_accessed_at === null || $staff->last_accessed_at->lte(now()->subMinutes(5)))) {
            $this->staffRepository->update($staff, [
                'last_accessed_at' => now(),
            ]);
        }

        return $staff;
    }

    /**
     * アクセストークンの再発行（古いトークンを無効化）
     */
    public function regenerateAccessToken(Staff $staff): string
    {
        $newToken = Str::random(32);

        $this->staffRepository->update($staff, [
            'access_token' => $newToken,
            'token_reissued_at' => now(),
            'reissue_count' => $staff->reissue_count + 1,
        ]);

        return $newToken;
    }

    /**
     * ステータス絞り込み文字列 ('1' / '0') を真偽値または null へ正規化
     */
    private function parseStatusFilter(?string $status): ?bool
    {
        if ($status === '1') {
            return true;
        }

        if ($status === '0') {
            return false;
        }

        return null;
    }
}
