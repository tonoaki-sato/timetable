<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderSectionsRequest;
use App\Http\Requests\StoreSectionRequest;
use App\Http\Requests\UpdateSectionRequest;
use App\Models\Section;
use App\Services\SectionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function __construct(
        protected SectionService $sectionService,
    ) {}

    /**
     * 担当班マスター一覧画面の表示
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Section::class);

        $viewData = $this->sectionService->getIndexViewData();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'sections' => $viewData['sections'],
            ]);
        }

        return view('sections.index', $viewData);
    }

    /**
     * 担当班マスターの新規登録処理
     */
    public function store(StoreSectionRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Section::class);

        try {
            $section = $this->sectionService->createSection($request->validated());
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['parent_section_id' => $e->getMessage()])->withInput();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "担当班マスター「{$section->name}」を登録しました。",
                'section' => $section->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('sections.index')
            ->with('status', "担当班マスター「{$section->name}」を登録しました。");
    }

    /**
     * 担当班マスターの更新処理
     */
    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $section);

        try {
            $updated = $this->sectionService->updateSection($section, $request->validated());
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['section_type' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "担当班マスター「{$updated->name}」を更新しました。",
                'section' => $updated->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('sections.index')
            ->with('status', "担当班マスター「{$updated->name}」を更新しました。");
    }

    /**
     * 担当班マスターの削除処理
     */
    public function destroy(Request $request, Section $section): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $section);

        $name = $section->name;

        try {
            $this->sectionService->deleteSection($section);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "担当班マスター「{$name}」を削除しました。",
                ]);
            }

            return redirect()->route('sections.index')
                ->with('status', "担当班マスター「{$name}」を削除しました。");
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('sections.index')
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * 担当班マスターの表示順一括更新（ドラッグ＆ドロップ用）
     */
    public function reorder(ReorderSectionsRequest $request): JsonResponse
    {
        $this->authorize('update', Section::class);

        $this->sectionService->reorderSections($request->validated('section_ids'));

        return response()->json([
            'success' => true,
            'message' => '担当班マスターの表示順を更新しました。',
        ]);
    }
}
