<?php

namespace App\Http\Middleware;

use App\Models\Portal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the portal this app runs as (PORTAL_SLUG) while the Portals page has
 * it paused or in maintenance. During maintenance the key link (?maintenance_key=...) lets a person in, and
 * a cookie keeps them in for a day, or until a new key is made.
 */
class CheckPortalMaintenance
{
    private const MINUTES = 60 * 24;

    public function handle(Request $request, Closure $next): Response
    {
        $portal = Portal::current();

        if ($portal?->isPaused()) {
            return $this->closed($request, $portal, 'Nobody can sign in here for now. Please contact the college office.');
        }

        if (! $portal?->is_down) {
            return $next($request);
        }

        $cookie = 'maintenance_pass_'.strtolower($portal->slug);
        $pass = hash('sha256', $portal->maintenance_secret_key);

        // Remember the key, and take it out of the address.
        if ($this->matches($portal->maintenance_secret_key, $request->query('maintenance_key'))) {
            return redirect($request->fullUrlWithoutQuery('maintenance_key'))
                ->withCookie(cookie($cookie, $pass, self::MINUTES));
        }

        if ($this->matches($pass, $request->cookie($cookie))) {
            return $next($request);
        }

        return $this->closed($request, $portal, $portal->maintenance_message ?: 'We are making some improvements. Please check back soon.');
    }

    private function closed(Request $request, Portal $portal, string $message): Response
    {
        $headers = ['Retry-After' => 300, 'Cache-Control' => 'no-store'];

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'maintenance' => true], 503, $headers)
            : response()->view('maintenance', ['name' => $portal->name, 'message' => $message, 'isPaused' => $portal->isPaused()], 503, $headers);
    }

    private function matches(string $expected, mixed $given): bool
    {
        return is_string($given) && hash_equals($expected, $given);
    }
}
