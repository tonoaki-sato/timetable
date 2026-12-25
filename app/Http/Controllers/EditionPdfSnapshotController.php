<?php

namespace App\Http\Controllers;

use App\Actions\PdfReport\BulkCreateEditionPdfSnapshotsAction;
use App\Actions\PdfReport\CreateEditionPdfSnapshotAction;
use App\Actions\PdfReport\DeleteEditionPdfSnapshotAction;
use App\Actions\PdfReport\DownloadEditionPdfSnapshotAction;
use App\Enums\PdfReportKey;
use App\Http\Requests\PdfReport\BulkStoreEditionPdfSnapshotsRequest;
use App\Http\Requests\PdfReport\StoreEditionPdfSnapshotRequest;
use App\Http\Requests\PdfReport\UpdateEditionPdfSnapshotRequest;
use App\Models\EditionPdfSnapshot;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use App\Services\WorkspaceContextService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EditionPdfSnapshotController extends Controller
{
    public function __construct(
        protected EditionPdfSnapshotRepositoryInterface $snapshotRepository,
        protected CreateEditionPdfSnapshotAction $createAction,
        protected BulkCreateEditionPdfSnapshotsAction $bulkCreateAction,
        protected DownloadEditionPdfSnapshotAction $downloadAction,
        protected DeleteEditionPdfSnapshotAction $deleteAction,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 単一帳票の確定版スナップショットを保存
     */
    public function store(StoreEditionPdfSnapshotRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request, (int) $validated['festival_edition_id']);
        $reportKey = PdfReportKey::from((string) $validated['report_key']);
        $targetId = isset($validated['target_id']) ? (int) $validated['target_id'] : null;
        $options = [
            'staff_scope' => $validated['staff_scope'] ?? 'edition',
            'target_date' => $validated['target_date'] ?? null,
            'time_slot_mode' => $validated['time_slot_mode'] ?? 'grouped',
        ];

        try {
            $snapshot = $this->createAction->execute(
                edition: $edition,
                reportKey: $reportKey,
                versionLabel: (string) $validated['version_label'],
                creator: $request->user(),
                targetId: $targetId,
                options: $options,
                includeSensitive: $request->boolean('include_sensitive'),
                notes: $validated['notes'] ?? null,
            );
        } catch (Throwable $e) {
            return redirect()
                ->route('pdf-reports.index', ['festival_edition_id' => $edition->id, 'tab' => 'catalog'])
                ->with('error', 'スナップショットの保存に失敗しました: '.$e->getMessage());
        }

        return redirect()
            ->route('pdf-reports.index', ['festival_edition_id' => $edition->id, 'tab' => 'snapshots'])
            ->with('success', "「{$snapshot->presenter()->displayTitle()}」を確定版「{$snapshot->version_label}」として保存しました。");
    }

    /**
     * 選択した複数帳票を一括確定保存
     */
    public function bulkStore(BulkStoreEditionPdfSnapshotsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request, (int) $validated['festival_edition_id']);
        $options = [
            'staff_scope' => $validated['staff_scope'] ?? 'edition',
            'target_date' => $validated['target_date'] ?? null,
            'time_slot_mode' => $validated['time_slot_mode'] ?? 'grouped',
        ];

        $result = $this->bulkCreateAction->execute(
            edition: $edition,
            items: $validated['items'],
            versionLabel: (string) $validated['version_label'],
            creator: $request->user(),
            options: $options,
            includeSensitive: $request->boolean('include_sensitive'),
            notes: $validated['notes'] ?? null,
        );

        $createdCount = count($result['created']);
        $failedCount = count($result['failed']);

        $redirect = redirect()->route('pdf-reports.index', [
            'festival_edition_id' => $edition->id,
            'tab' => 'snapshots',
            'batch_key' => $createdCount > 0 ? $result['batch_key'] : null,
        ]);

        if ($createdCount > 0 && $failedCount === 0) {
            return $redirect->with('success', "{$createdCount}件の帳票を確定版「{$validated['version_label']}」として一括保存しました。");
        }

        if ($createdCount > 0 && $failedCount > 0) {
            $failedNames = implode('、', array_column($result['failed'], 'label'));

            return $redirect->with('warning', "{$createdCount}件を保存しましたが、{$failedCount}件で失敗しました（{$failedNames}）。");
        }

        $reason = $result['failed'][0]['reason'] ?? '不明なエラー';

        return $redirect->with('error', "一括保存に失敗しました: {$reason}");
    }

    /**
     * 保存済みスナップショットPDFのダウンロード（?inline=1 でブラウザ表示）
     */
    public function download(Request $request, EditionPdfSnapshot $snapshot): StreamedResponse
    {
        $this->authorize('view', $snapshot);

        return $this->downloadAction->execute($snapshot, $request->boolean('inline'));
    }

    /**
     * スナップショットの版名・メモ・ロック状態を更新
     */
    public function update(UpdateEditionPdfSnapshotRequest $request, EditionPdfSnapshot $snapshot): RedirectResponse
    {
        $validated = $request->validated();
        $payload = [
            'version_label' => (string) $validated['version_label'],
            'notes' => $validated['notes'] ?? null,
        ];

        if ($request->has('is_locked')) {
            $payload['is_locked'] = $request->boolean('is_locked');
        }

        $this->snapshotRepository->update($snapshot, $payload);

        return redirect()
            ->route('pdf-reports.index', [
                'festival_edition_id' => $snapshot->festival_edition_id,
                'tab' => 'snapshots',
            ])
            ->with('success', "スナップショット「{$payload['version_label']}」を更新しました。");
    }

    /**
     * スナップショットの削除（未ロックかつ管理者のみ）
     */
    public function destroy(EditionPdfSnapshot $snapshot): RedirectResponse
    {
        $this->authorize('delete', $snapshot);

        $editionId = $snapshot->festival_edition_id;
        $label = $snapshot->presenter()->displayTitle().' / '.$snapshot->version_label;

        try {
            $this->deleteAction->execute($snapshot);
        } catch (DomainException $e) {
            return redirect()
                ->route('pdf-reports.index', ['festival_edition_id' => $editionId, 'tab' => 'snapshots'])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pdf-reports.index', ['festival_edition_id' => $editionId, 'tab' => 'snapshots'])
            ->with('success', "スナップショット「{$label}」を削除しました。");
    }
}
