<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    /**
     * さくら SNI SSL プロキシ判定および HTTPS 強制リダイレクト
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('security.trust_sakura_ssl_proxy') && $request->headers->has('X-Sakura-Forwarded-For')) {
            $request->server->set('HTTPS', 'on');
            $request->server->set('SERVER_PORT', 443);
        }

        if (config('security.force_https') && ! $request->isSecure()) {
            $secureUrl = 'https://'.$request->getHttpHost().$request->getRequestUri();
            $status = in_array($request->getMethod(), ['GET', 'HEAD'], true) ? 301 : 308;

            return redirect()->away($secureUrl, $status);
        }

        return $next($request);
    }
}
