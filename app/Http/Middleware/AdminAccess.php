<?php

namespace App\Http\Middleware;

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
        if ($route === null || ! isset(self::ROLES[$role])) {
            return false;
        }

        if (str_starts_with($route, 'admin.webinars.')) {
            return in_array($role, ['super_admin', 'supervisor'], true);
        }
        if (str_starts_with($route, 'admin.projects.')) {
            if (in_array($role, ['super_admin', 'supervisor'], true)) {
                return true;
            }

            return $role === 'operasional' && in_array($route, [
                'admin.projects.index', 'admin.projects.show', 'admin.projects.status',
                'admin.projects.tasks.status', 'admin.projects.revisions.store', 'admin.projects.revisions.resolve',
            ], true);
        }

        if (str_starts_with($route, 'admin.profile.')) {
            return $role === 'super_admin';
        }

        $consultationRoutes = [
            'admin.logout', 'admin.dashboard', 'admin.consultations.index',
            'admin.consultations.show', 'admin.consultations.update', 'admin.consultations.attachments.download',
        ];

        return match ($role) {
            'super_admin' => true,
            'supervisor', 'operasional' => ! str_starts_with($route, 'admin.users.') || $route === 'admin.users.index',
            'telemarketing' => in_array($route, [...$consultationRoutes,
                'admin.consultations.create', 'admin.consultations.store', 'admin.consultations.email',
                'admin.consultations.edit', 'admin.consultations.identity', 'admin.consultations.attachments.store', 'admin.consultations.attachments.update',
                'admin.consultations.import', 'admin.consultations.template',
            ], true),
            default => false,
        };
    }

    /** Website metrics are available only to management, not other consultation roles. */
    public static function canViewWebsiteVisitors(string $role): bool
    {
        return in_array($role, ['super_admin', 'supervisor'], true);
    }

    public static function record(?int $actor, string $event, ?string $target = null): void
    {
        DB::table('admin_activities')->insert(compact('actor', 'event', 'target') + ['created_at' => now()]);
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route()->getName();
        if (! $user->is_active || ! isset(self::ROLES[$user->role]) ||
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
