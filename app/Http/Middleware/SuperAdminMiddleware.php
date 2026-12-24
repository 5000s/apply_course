<?php

namespace App\Http\Middleware;

use App\Services\UserAccessPolicy;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * อนุญาตเฉพาะผู้ใช้ role = superadmin (เช่น เมนูจัดการผู้ใช้)
 */
class SuperAdminMiddleware
{
    public function handle($request, Closure $next)
    {
        if (Auth::check() && UserAccessPolicy::canManageUsers(Auth::user()->role)) {
            return $next($request);
        }

        abort(403, 'เฉพาะ superadmin เท่านั้น');
    }
}
