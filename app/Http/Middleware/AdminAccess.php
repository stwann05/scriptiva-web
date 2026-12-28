<?php

namespace App\Http\Middleware;

use App\Support\AdminPermissions;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminAccess
{
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'supervisor' => 'Supervisor',
        'telemarketing' => 'Telemarketing',
        'operasional' => 'Operasional',
    ];

    /** A single access rule for both routes and visible admin navigation/actions. */
    public static function allows(string $role, ?string $route): bool
    {
        if ($route === null || ! str_starts_with($route, 'admin.')) {
            return false;
        }
        if ($role === 'super_admin') {
            return true;
        }
        if (! AdminPermissions::known($role)) {
            return false;
        }
        if (in_array($route, ['admin.dashboard', 'admin.logout'], true)) {
            return true;
        }
        foreach (AdminPermissions::catalog() as $permission => [$label,$routes]) {
            if (in_array($route, $routes, true) && AdminPermissions::has($role, $permission)) {
                return true;
            }
        }

        return false;
    }

    /** Website metrics are available only to management, not other consultation roles. */
    public static function canViewWebsiteVisitors(string $role): bool
    {
        return AdminPermissions::has($role, 'website.visitors');
    }

    public static function record(?int $actor, string $event, ?string $target = null): void
    {
        DB::table('admin_activities')->insert(compact('actor', 'event', 'target') + ['created_at' => now()]);
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route()->getName();
        if (! $user->is_active || ! AdminPermissions::known($user->role) ||
            (! Auth::viaRemember() && (int) $request->session()->get('admin_version') !== (int) $user->access_version)) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        }
        $request->session()->put('admin_version', $user->access_version);

        $allowed = self::allows($user->role, $route);
        if (! $allowed) {
            self::record($user->id, 'Ditolak • '.$route);
            abort(403);
        }
        $target = collect($request->route()->parameters())
            ->map(fn ($value) => $value instanceof Model
                ? $value->getKey() : (is_numeric($value) ? $value : null))->filter()->implode(', ');
        $response = $next($request);
        if ($response->getStatusCode() < 400 && ! $request->routeIs('admin.consultations.email', 'admin.consultations.store', 'admin.consultations.import', 'admin.profile.save', 'admin.profile.verify', 'admin.users.store', 'admin.users.update', 'admin.users.destroy')) {
            self::record($user->id, $route, $target ?: null);
        }

        return $response;
    }
}
