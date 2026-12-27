<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        // Laravel's debug page needs its own inline scripts. It never exists in production.
        if (! ($response->isServerError() && config('app.debug'))) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        }

        $response->headers->add([
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
        ]);

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $vite = $this->viteDevServer();

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$vite}",
            "style-src 'self' 'nonce-{$nonce}'{$vite}",
            "img-src 'self' data:{$vite}",
            "font-src 'self'{$vite}",
            "connect-src 'self'{$vite}".str_replace(' http', ' ws', $vite),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * The Vite server, only while `npm run dev` is running on a developer's machine.
     */
    private function viteDevServer(): string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return '';
        }

        return ' '.trim((string) file_get_contents(Vite::hotFile()));
    }
}
