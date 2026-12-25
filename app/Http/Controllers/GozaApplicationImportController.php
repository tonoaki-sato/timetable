<?php

namespace App\Http\Controllers;

use App\Actions\Goza\ImportGozaWebCsvAction;
use App\Http\Requests\Goza\CommitGozaWebCsvRequest;
use App\Http\Requests\Goza\PreviewGozaWebCsvRequest;
use App\Models\GozaApplication;
use App\Services\GozaApplicationService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GozaApplicationImportController extends Controller
{
    public function __construct(
        protected GozaApplicationService $applicationService,
        protected ImportGozaWebCsvAction $importAction,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('import', GozaApplication::class);

        $viewData = $this->applicationService->getImportViewData();
        $previewToken = $request->session()->get('goza_csv_active_token');
        $previewPayload = is_string($previewToken)
            ? $request->session()->get("goza_csv_previews.{$previewToken}")
            : null;
        $requestedEditionId = $request->filled('festival_edition_id') ? $request->integer('festival_edition_id') : null;

        return view('goza.applications.import', array_merge($viewData, [
            'previewToken' => is_array($previewPayload) ? $previewToken : null,
            'previewRows' => $previewPayload['rows'] ?? [],
            'selectedEditionId' => $previewPayload['edition_id']
                ?? $requestedEditionId
                ?? $this->workspaceContextService->getSelectedEdition($request)?->id
                ?? $viewData['editions']->first()?->id,
        ]));
    }

    public function preview(PreviewGozaWebCsvRequest $request): RedirectResponse
    {
        $this->authorize('import', GozaApplication::class);

        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request, (int) $request->validated('festival_edition_id'));
        $previewRows = $this->importAction->preview($edition, $request->file('csv_file'));

        $token = Str::uuid()->toString();
        $request->session()->put("goza_csv_previews.{$token}", [
            'edition_id' => $edition->id,
            'rows' => $previewRows,
        ]);
        $request->session()->put('goza_csv_active_token', $token);

        return redirect()->route('goza.applications.import')
            ->with('status', count($previewRows).'件のCSV行を解析しました。重複・テスト候補・警告を確認して「一括確定」を実行してください。');
    }

    public function commit(CommitGozaWebCsvRequest $request): RedirectResponse
    {
        $this->authorize('import', GozaApplication::class);

        $token = (string) $request->validated('preview_token');
        $previewPayload = $request->session()->get("goza_csv_previews.{$token}");

        if (! is_array($previewPayload) || empty($previewPayload['rows'])) {
            return redirect()->route('goza.applications.import')
                ->withErrors(['csv_file' => 'プレビューデータの有効期限が切れているか存在しません。再度CSVをアップロードしてください。']);
        }

        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request, (int) $previewPayload['edition_id']);
        $result = $this->importAction->commit(
            $edition,
            $previewPayload['rows'],
            $request->validated('rows', []),
        );

        $request->session()->forget(["goza_csv_previews.{$token}", 'goza_csv_active_token']);

        return redirect()->route('goza.applications.index', ['festival_edition_id' => $edition->id])
            ->with('success', "CSV取込が完了しました（登録: {$result['imported']}件 / テスト除外: {$result['test_excluded']}件 / スキップ: {$result['skipped']}件）。");
    }
}
