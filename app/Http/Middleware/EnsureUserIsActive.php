<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            $user->tokens()->delete();

            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                abort(403, __('users.messages.account_suspended'));
            }

            return redirect()
                ->route('filament.admin.auth.login')
                ->with('error', __('users.messages.account_suspended'));
        }

        return $next($request);
    }
}
