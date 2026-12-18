<?php

namespace App\Http\Controllers;

use App\Enums\WorkspaceMode;
use App\Http\Requests\UpdateWorkspaceContextRequest;
use App\Services\WorkspaceContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class WorkspaceContextController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 選択中の開催回次・運行日・表示モード（準備/当日）をセッションへ保存し適切にリダイレクト
     */
    public function update(UpdateWorkspaceContextRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $editionId = isset($validated['festival_edition_id']) ? (int) $validated['festival_edition_id'] : null;
        $timetableId = isset($validated['timetable_id']) ? (int) $validated['timetable_id'] : null;
        $mode = isset($validated['mode']) ? WorkspaceMode::tryFrom((string) $validated['mode']) : null;
        $changedField = (string) ($validated['changed_field'] ?? ($mode !== null ? 'mode' : ($timetableId !== null ? 'timetable' : 'edition')));

        $context = $this->workspaceContextService->updateSelection(
            $request,
            $editionId,
            $timetableId,
            $mode,
            $changedField,
        );

        $redirect = $this->workspaceContextService->resolveSwitchRedirect(
            $validated['current_url'] ?? $request->headers->get('referer'),
            $context,
            $changedField,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'edition_id' => $context->edition?->id,
                'timetable_id' => $context->timetable?->id,
                'mode' => $context->mode->value,
                'redirect_url' => $redirect['url'],
                'notice' => $redirect['notice'],
            ]);
        }

        $response = redirect($redirect['url']);
        if ($redirect['notice'] !== null) {
            $response->with('info', $redirect['notice']);
        }

        return $response;
    }
}
