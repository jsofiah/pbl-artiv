<?php

namespace App\Http\Middleware;

use App\Services\SidebarBadgeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MarkSidebarMenuRead
{
    public function __construct(private readonly SidebarBadgeService $badges) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->ajax()) {
            $user      = $request->user();
            $routeName = $request->route()?->getName();
            $menuKey   = $routeName ? (SidebarBadgeService::ROUTE_MENU_MAP[$routeName] ?? null) : null;

            if ($user && $menuKey) {
                $allowed = ($user->isAdmin() && str_starts_with($menuKey, 'admin.'))
                    || ($user->isDesigner() && str_starts_with($menuKey, 'designer.'));

                if ($allowed) {
                    $this->badges->markSeen($user, $menuKey);
                }
            }
        }

        return $next($request);
    }
}
