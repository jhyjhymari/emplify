<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, $permission = null)
    {
        $user = session('user');

        if (!$user) {
            return redirect()->route('login');
        }

        // IT Head (DPT02) is never restricted by permission overrides
        if (($user['dept_code'] ?? '') === 'DPT02') {
            return $next($request);
        }

        if ($permission && empty($user['permissions'][$permission])) {
            abort(403, 'Access Denied: You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
