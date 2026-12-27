<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStaffJoinRequest;
use App\Models\FeatureSetting;
use App\Services\FeatureSettingService;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class StaffJoinController extends Controller
{
    public function __construct(
        protected StaffService $staffService,
        protected FeatureSettingService $featureSettingService
    ) {}

    /**
     * スタッフセルフ登録画面の表示
     */
    public function create(Request $request): View|RedirectResponse
    {
        // 1. 二重登録防止: 端末Cookieに有効なスタッフ登録が存在するか判定
        $token = $request->cookie('staff_token');
        if ($token) {
            $existingStaff = $this->staffService->getStaffByToken($token);
            if ($existingStaff && $existingStaff->is_active) {
                return redirect()->route('staff.join.completed')
                    ->with('registered_staff_id', $existingStaff->id)
                    ->with('info', 'すでにスタッフ登録が完了しています。');
            }
        }

        // 2. セルフ登録機能のオープン（オン・オフおよび受付日時）判定
        $status = $this->featureSettingService->getFeatureStatus(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION);
        if (! $status['isOpen']) {
            return view('staff.join-closed', [
                'status' => $status,
            ]);
        }

        return view('staff.join');
    }

    /**
     * スタッフセルフ登録処理
     */
    public function store(StoreStaffJoinRequest $request): RedirectResponse
    {
        // 1. 二重登録防止: 端末Cookieに有効なスタッフ登録が存在するか判定
        $token = $request->cookie('staff_token');
        if ($token) {
            $existingStaff = $this->staffService->getStaffByToken($token);
            if ($existingStaff && $existingStaff->is_active) {
                return redirect()->route('staff.join.completed')
                    ->with('registered_staff_id', $existingStaff->id)
                    ->with('info', 'すでにスタッフ登録が完了しています。');
            }
        }

        // 2. セルフ登録機能のオープン判定
        if (! $this->featureSettingService->isFeatureOpen(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION)) {
            return redirect()->route('staff.join')
                ->with('error', '現在、スタッフセルフ登録の受付は停止しております。');
        }

        $validated = $request->validated();

        // 3. 重複登録の疑いチェック（氏名またはフリガナの正規化一致時はブロック）
        if ($this->staffService->hasDuplicateSuspectForSelfJoin($validated['name'], $validated['kana'])) {
            return redirect()->route('staff.join')
                ->withInput()
                ->with(
                    'duplicate_alert',
                    'ご入力いただいたお名前またはフリガナと一致するスタッフがすでに登録されている可能性があります。重複登録を防ぐため登録を停止しました。実行委員全体LINEからシステム管理者へお問い合わせください。'
                );
        }

        $staff = $this->staffService->registerSelfStaff($validated);

        // 端末自動認識用の長期Cookie（30日間）を安全属性付きでキューに追加
        Cookie::queue(Cookie::make(
            name: 'staff_token',
            value: $staff->access_token,
            minutes: 60 * 24 * 30,
            path: '/',
            domain: null,
            secure: (bool) (config('session.secure') ?? $request->isSecure()),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));

        return redirect()->route('staff.join.completed')
            ->with('registered_staff_id', $staff->id)
            ->with('success', 'スタッフ登録が完了しました！');
    }

    /**
     * スタッフセルフ登録完了画面の表示
     */
    public function completed(Request $request): View|RedirectResponse
    {
        $staffId = $request->session()->get('registered_staff_id');

        if (! $staffId) {
            // Cookieからの復帰試行
            $token = $request->cookie('staff_token');
            if ($token) {
                $staff = $this->staffService->getStaffByToken($token);
                if ($staff && $staff->is_active) {
                    return view('staff.join-completed', ['staff' => $staff]);
                }
            }

            return redirect()->route('staff.join');
        }

        $staff = $this->staffService->findById((int) $staffId);
        if (! $staff || ! $staff->is_active) {
            return redirect()->route('staff.join');
        }

        return view('staff.join-completed', [
            'staff' => $staff,
        ]);
    }
}
