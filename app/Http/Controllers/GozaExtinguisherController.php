<?php

namespace App\Http\Controllers;

use App\Http\Requests\Goza\PairGozaExtinguisherRequest;
use App\Http\Requests\Goza\UpdateGozaExtinguisherRequest;
use App\Models\GozaExtinguisherAllocation;
use App\Models\Timetable;
use App\Services\GozaExtinguisherCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class GozaExtinguisherController extends Controller
{
    public function __construct(
        protected GozaExtinguisherCalculatorService $calculatorService,
    ) {}

    /**
     * 消火器必要本数算定・配布計画 & 配置制約チェック画面
     */
    public function index(Timetable $timetable): View
    {
        $this->authorize('viewAny', GozaExtinguisherAllocation::class);

        $data = $this->calculatorService->getScreenData($timetable);

        return view('goza.extinguishers.index', [
            'timetable' => $timetable,
            'allocations' => $data['allocations'],
            'eligibleItems' => $data['eligible_items'],
            'excludedItems' => $data['excluded_items'],
            'summary' => $data['summary'],
            'validation' => $data['validation'],
        ]);
    }

    /**
     * 4ルールに基づく自動再算定
     */
    public function recalculate(Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', GozaExtinguisherAllocation::class);

        $result = $this->calculatorService->recalculateForTimetable($timetable);
        $count = $result['allocations']->count();

        return redirect()
            ->route('timetables.goza.extinguishers.index', $timetable)
            ->with('success', "消火器配布計画を4ルールで自動算定しました（必要本数: {$count} 本）。");
    }

    /**
     * 2ブースを手動で共用（2店舗1本）にペアリング
     */
    public function pair(PairGozaExtinguisherRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', GozaExtinguisherAllocation::class);

        $validated = $request->validated();

        try {
            $allocation = $this->calculatorService->pairItems(
                $timetable,
                (int) $validated['first_item_id'],
                (int) $validated['second_item_id'],
                $validated['notes'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('timetables.goza.extinguishers.index', $timetable)
                ->withErrors(['pair' => $e->getMessage()]);
        }

        return redirect()
            ->route('timetables.goza.extinguishers.index', $timetable)
            ->with('success', "消火器 {$allocation->extinguisher_code}（2店舗共用）を設定しました。");
    }

    /**
     * 共用割当を単独配置へ分割
     */
    public function split(Timetable $timetable, GozaExtinguisherAllocation $gozaExtinguisherAllocation): RedirectResponse
    {
        $this->authorize('update', $gozaExtinguisherAllocation);

        try {
            $this->calculatorService->splitAllocation($timetable, $gozaExtinguisherAllocation);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('timetables.goza.extinguishers.index', $timetable)
                ->withErrors(['split' => $e->getMessage()]);
        }

        return redirect()
            ->route('timetables.goza.extinguishers.index', $timetable)
            ->with('success', '共用消火器を各ブース単独配置へ分割し、番号を再採番しました。');
    }

    /**
     * 配置メモ・設置場所補足更新
     */
    public function update(UpdateGozaExtinguisherRequest $request, Timetable $timetable, GozaExtinguisherAllocation $gozaExtinguisherAllocation): RedirectResponse
    {
        $this->authorize('update', $gozaExtinguisherAllocation);

        $validated = $request->validated();
        $this->calculatorService->updateNotes($gozaExtinguisherAllocation, $validated['notes'] ?? null);

        return redirect()
            ->route('timetables.goza.extinguishers.index', $timetable)
            ->with('success', "消火器 {$gozaExtinguisherAllocation->extinguisher_code} の配置メモを更新しました。");
    }
}
