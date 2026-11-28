<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncWorkspaceContext
{
    public function __construct(
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 認証済みGETリクエストのルート／クエリパラメータから選択中コンテキストを同期
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && $request->isMethod('GET') && ! $request->expectsJson()) {
            $this->workspaceContextService->syncFromRequest($request);
        }

        return $next($request);
    }
}
