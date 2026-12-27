<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    /**
     * ユーザー一覧・検索画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $viewData = $this->userService->getIndexViewData(
            search: $request->filled('search') ? (string) $request->input('search') : null,
            role: $request->filled('role') ? (string) $request->input('role') : null,
            status: $request->has('status') && $request->input('status') !== '' ? (string) $request->input('status') : null,
            sort: $request->filled('sort') ? (string) $request->query('sort') : null,
            direction: $request->filled('direction') ? (string) $request->query('direction') : null,
        );

        return view('users.index', $viewData);
    }

    /**
     * ユーザー新規登録処理（admin専用）
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $this->userService->createUser(
            $request->validated(),
            $request->boolean('is_active', true)
        );

        return redirect()->route('users.index')->with('success', 'ユーザーを新規登録しました。');
    }

    /**
     * ユーザー情報更新処理（admin または本人）
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $this->userService->updateUser(
            $user,
            $request->user(),
            $request->validated(),
            $request->filled('password'),
            $request->boolean('is_active')
        );

        return redirect()->route('users.index')->with('success', 'ユーザー情報を更新しました。');
    }

    /**
     * 自身のプロフィール詳細モーダル表示へのリダイレクト
     */
    public function profile(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        return redirect()->route('users.index', ['detail' => $request->user()->id]);
    }

    /**
     * ユーザー削除処理（admin専用）
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $userName = $user->name;
        $this->userService->deleteUser($user);

        return redirect()->route('users.index')->with('success', "ユーザー「{$userName}」を削除しました。");
    }
}
