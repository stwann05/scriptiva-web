<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminAccess
{
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'supervisor' => 'Supervisor',
        'telemarketing' => 'Telemarketing',
    ];

    public static function record(?int $actor, string $event, ?string $target = null): void
    {
        DB::table('admin_activities')->insert(compact('actor','event','target') + ['created_at' => now()]);
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route()->getName();
        if (!$user->is_active || !isset(self::ROLES[$user->role]) ||
            (!Auth::viaRemember() && (int) $request->session()->get('admin_version') !== (int) $user->access_version)) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login');
        }
        $request->session()->put('admin_version', $user->access_version);

        $allowed = match ($user->role) {
            'super_admin' => true,
            'supervisor' => !$request->routeIs('admin.users.*') || $route === 'admin.users.index',
            default => in_array($route, [
                'admin.logout', 'admin.dashboard', 'admin.consultations.index',
                'admin.profile.show','admin.profile.save','admin.profile.verify',
                'admin.consultations.show', 'admin.consultations.update', 'admin.consultations.email',
            ], true),
        };
        if (!$allowed) {
            self::record($user->id, 'Ditolak • '.$route);
            abort(403);
        }
        $target = collect($request->route()->parameters())
            ->map(fn ($value) => $value instanceof \Illuminate\Database\Eloquent\Model
                ? $value->getKey() : (is_numeric($value) ? $value : null))->filter()->implode(', ');
        $response = $next($request);
        if ($response->getStatusCode() < 400 && !$request->routeIs('admin.consultations.email','admin.profile.save','admin.profile.verify','admin.users.store','admin.users.update','admin.users.destroy')) {
            self::record($user->id, $route, $target ?: null);
        }
        return $response;
    }
}
