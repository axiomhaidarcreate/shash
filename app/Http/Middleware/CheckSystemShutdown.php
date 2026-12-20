<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSystemShutdown
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $isShutdown = Setting::where('key', 'system_shutdown')->value('value') === '1';
        } catch (\Throwable $e) {
            $isShutdown = false;
        }

        if (!$isShutdown) {
            return $next($request);
        }

        // If visiting /system-power while shut down:
        // - if already signed in as system_power -> allow access
        // - if signed in as any other role -> log out so login page opens cleanly
        // - if guest -> redirect to /login
        if ($request->is('system-power')) {
            if (Auth::check() && Auth::user()->hasRole('system_power')) {
                return $next($request);
            }
            if (Auth::check()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            return redirect()->route('login');
        }

        // If visiting /login while shut down as any user other than system_power, log them out so /login renders cleanly
        if ($request->is('login') && Auth::check() && !Auth::user()->hasRole('system_power')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Always allow login/logout and static/PWA assets so system_power can sign in
        if (
            $request->is('system-status-ping') ||
            $request->is('login') ||
            $request->is('logout') ||
            $request->is('manifest.json') ||
            $request->is('sw.js') ||
            $request->is('images/*') ||
            $request->is('icons/*') ||
            $request->is('api/login') ||
            ($request->is('livewire*') && str_contains((string) $request->headers->get('referer'), '/login'))
        ) {
            return $next($request);
        }

        // Only system_power account can access the system while shut down (even admin is blocked)
        if (Auth::check() && Auth::user()->hasRole('system_power')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'النظام متوقف حالياً من قبل الإدارة.',
                'shutdown' => true,
            ], 503);
        }

        return response()->view('system-shutdown', [], 503);
    }
}
