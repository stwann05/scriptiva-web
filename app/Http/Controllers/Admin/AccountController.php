<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\AdminAccess;
use App\Models\User;
use App\Support\AdminPermissions;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AccountController
{
    private function resolveRole(array $data): array
    {
        if ($data['role'] === 'other') {
            $data['role'] = AdminPermissions::createCustom($data['custom_role'])->key;
        }
        unset($data['custom_role']);

        return $data;
    }

    public function index()
    {
        return view('admin.accounts', [
            'users' => User::orderBy('name')->paginate(20),
            'roles' => AdminPermissions::roles(),
        ]);
    }

    private function normalizeUsername(Request $request): void
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
    }

    private function usernameRules(?User $user = null): array
    {
        $unique = Rule::unique('users', 'username');
        if ($user) {
            $unique->ignore($user);
        }

        return ['required', 'string', 'min:3', 'max:32', 'regex:/^[a-z0-9][a-z0-9._-]*$/D', $unique];
    }

    public function username(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        $this->normalizeUsername($request);
        $data = $request->validate(['username' => $this->usernameRules($user)]);
        DB::transaction(function () use ($data, $user) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $account->username = $data['username'];
            $account->save();
            AdminAccess::record(auth()->id(), 'Username diperbarui', (string) $account->id);
        });

        return back()->with('status', 'Username tersimpan.');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        $this->normalizeUsername($request);
        $data = $request->validate([
            'username' => $this->usernameRules(),
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', Rule::in([...array_keys(AdminPermissions::roles()), 'other'])],
            'custom_role' => 'nullable|required_if:role,other|string|max:60|regex:/^[\pL\pN][\pL\pN ._-]*$/u',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        DB::transaction(function () use ($data) {
            $data = $this->resolveRole($data);
            $user = new User;
            $user->forceFill($data + ['is_active' => true])->save();
            AdminAccess::record(auth()->id(), 'Akun dibuat • '.$user->role, (string) $user->id);
        });

        return back()->with('status', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        abort_if($request->user()->is($user), 403);
        $data = $request->validate([
            'role' => ['required', Rule::in([...array_keys(AdminPermissions::roles()), 'other'])],
            'custom_role' => 'nullable|required_if:role,other|string|max:60|regex:/^[\pL\pN][\pL\pN ._-]*$/u',
            'is_active' => 'required|boolean',
        ]);
        DB::transaction(function () use ($data, $user) {
            $admins = User::where('role', 'super_admin')->where('is_active', true)->lockForUpdate()->get();
            abort_unless($admins->contains('id', auth()->id()), 403);
            $account = User::lockForUpdate()->findOrFail($user->id);
            $before = $account->role.'/'.(int) $account->is_active;
            $account->forceFill($this->resolveRole($data));
            if (! $account->isDirty(['role', 'is_active'])) {
                return;
            }
            $account->remember_token = null;
            $account->access_version++;
            $account->save();
            AdminAccess::record(auth()->id(), $before.' → '.$account->role.'/'.(int) $account->is_active, (string) $account->id);
        });

        return back()->with('status', 'Hak akses tersimpan.');
    }

    public function destroy(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->role === 'super_admin' && $actor->is_active && ! $actor->is($user), 403);
        $request->validate(['confirm_delete' => 'accepted']);

        return DB::transaction(function () use ($actor, $user) {
            $locked = User::whereIn('id', [$actor->id, $user->id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $admin = $locked->get($actor->id);
            $target = $locked->get($user->id);
            abort_unless($admin && $admin->role === 'super_admin' && $admin->is_active, 403);
            abort_unless($target, 404);
            $articles = DB::table('articles')->where('author_id', $target->id);
            if ($articles->exists()) {
                $column = collect(Schema::getColumns('articles'))->firstWhere('name', 'author_id');
                if (empty($column['nullable'])) {
                    return back()->withErrors(['user' => 'Alihkan artikel pengguna ini ke penulis lain sebelum menghapus akun.']);
                }
                $articles->update(['author_id' => null]);
            }
            $id = (string) $target->id;
            abort_unless($target->delete(), 409);
            AdminAccess::record($admin->id, 'Akun dihapus • '.$target->role, $id);

            return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dihapus.');
        }, 3);
    }

    private function describeActivity(string $event): array
    {
        $roles = AdminPermissions::roles();
        $parts = explode(' • ', $event, 2);
        $detail = $parts[1] ?? '';
        $role = $roles[$detail] ?? $detail;
        if (str_contains($event, ' → ')) {
            $label = static function ($part) use ($roles) {
                [$key,$status] = array_pad(explode('/', $part, 2), 2, '');

                return ($roles[$key] ?? $key).' ('.($status === '1' ? 'aktif' : 'nonaktif').')';
            };
            [$from,$to] = explode(' → ', $event, 2);

            return ['UPDATE_USER', 'Mengubah akses dari '.$label($from).' menjadi '.$label($to)];
        }
        $known = match ($parts[0]) {
            'Login','LOGIN' => ['LOGIN', 'Berhasil masuk ke panel admin'],
            'admin.logout','LOGOUT' => ['LOGOUT', 'Keluar dari panel admin'],
            'admin.dashboard' => ['DASHBOARD', 'Membuka dasbor'],
            'Akun dibuat','CLI' => ['CREATE_USER', 'Membuat akun dengan peran '.$role],
            'Super Admin pertama via CLI' => ['CREATE_USER', 'Mengaktifkan Super Admin pertama'],
            'Akun dihapus' => ['DELETE_USER', 'Menghapus akun dengan peran '.$role],
            'Username diperbarui' => ['UPDATE_USERNAME', 'Memperbarui username'],
            'admin.consultations.attachments.download' => ['DOWNLOAD_ATTACHMENT', 'Mengunduh dokumen konsultasi'],
            'consultation.whatsapp.created' => ['CREATE_CONSULTATION', 'Menambahkan klien dari WhatsApp'],
            'mail.accepted' => ['SEND_EMAIL', 'Server email menerima balasan konsultasi'],
            'mail.failed' => ['EMAIL_FAILED', 'Pengiriman balasan belum terkonfirmasi'],
            'admin.profile.show' => ['VIEW_PROFILE', 'Membuka profil sendiri'],
            'profile.saved' => ['UPDATE_PROFILE', 'Memperbarui profil sendiri'],
            'profile.password' => ['CHANGE_PASSWORD', 'Mengganti kata sandi sendiri'],
            'profile.email' => ['CHANGE_EMAIL', 'Memverifikasi dan mengganti email sendiri'],
            'Ditolak' => ['ACCESS_DENIED', 'Akses ditolak untuk '.$detail],
            'RESET_USER_PASSWORD' => ['RESET_USER_PASSWORD', 'Berhasil mengatur ulang kata sandi melalui email'],
            default => null,
        };
        if ($known) {
            return $known;
        }
        $modules = [
            'consultations' => ['CONSULTATION', 'konsultasi'], 'articles' => ['ARTICLE', 'artikel'],
            'services' => ['SERVICE', 'layanan'], 'packages' => ['PACKAGE', 'paket'],
            'testimonials' => ['TESTIMONIAL', 'testimoni'], 'portfolio' => ['PORTFOLIO', 'portofolio'],
            'faqs' => ['FAQ', 'FAQ'], 'users' => ['USER', 'pengguna'], 'activities' => ['LOG', 'log aktivitas'],
        ];
        $actions = [
            'index' => ['VIEW', 'Membuka daftar'], 'show' => ['DETAIL', 'Melihat detail'],
            'edit' => ['EDIT', 'Membuka formulir perubahan'], 'create' => ['NEW', 'Membuka formulir tambah'],
            'store' => ['CREATE', 'Mengirim permintaan penambahan'], 'update' => ['UPDATE', 'Mengirim perubahan'],
            'destroy' => ['DELETE', 'Mengirim permintaan penghapusan'], 'export' => ['EXPORT', 'Meminta ekspor CSV'],
            'username' => ['USERNAME', 'Mengirim perubahan username'],
        ];
        [$prefix,$module,$action] = array_pad(explode('.', $event, 3), 3, '');
        if ($prefix === 'admin' && isset($modules[$module],$actions[$action])) {
            return [$actions[$action][0].'_'.$modules[$module][0], $actions[$action][1].' '.$modules[$module][1]];
        }

        return ['OTHER', $event];
    }

    public function activities(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100', 'actor' => 'nullable|integer',
            'type' => 'nullable|string|max:64', 'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);
        $from = $request->input('from');
        $to = $request->input('to');
        if ($from && $to && $from > $to) {
            return redirect()->route('admin.activities.index')->withErrors(['to' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }
        $q = trim((string) $request->input('q'));
        $type = $request->input('type');
        $catalog = [];
        $types = [];
        foreach (DB::table('admin_activities')->distinct()->pluck('event') as $event) {
            $catalog[$event] = $this->describeActivity($event);
            $types[$catalog[$event][0]] = true;
        }
        ksort($types);
        $zone = config('app.timezone', 'UTC');
        $hasUsername = Schema::hasColumn('users', 'username');
        $base = DB::table('admin_activities as a')->leftJoin('users as u', 'a.actor', '=', 'u.id');
        if ($request->filled('actor')) {
            $base->where('a.actor', $request->integer('actor'));
        }
        if ($from) {
            $base->where('a.created_at', '>=', CarbonImmutable::parse($from, 'Asia/Jakarta')->setTimezone($zone));
        }
        if ($to) {
            $base->where('a.created_at', '<', CarbonImmutable::parse($to, 'Asia/Jakarta')->addDay()->setTimezone($zone));
        }
        if ($type) {
            $base->whereIn('a.event', array_keys(array_filter($catalog, fn ($item) => $item[0] === $type)));
        }
        if ($q !== '') {
            $matches = array_keys(array_filter($catalog, fn ($item) => mb_stripos(implode(' ', $item), $q) !== false));
            $base->where(function ($query) use ($q, $matches, $hasUsername) {
                $like = '%'.$q.'%';
                $query->where('u.name', 'like', $like)->orWhere('a.target', 'like', $like)
                    ->orWhere('a.event', 'like', $like)->orWhereIn('a.event', $matches);
                if ($hasUsername) {
                    $query->orWhere('u.username', 'like', $like);
                }
                if (mb_stripos('Sistem', $q) !== false) {
                    $query->orWhereNull('a.actor');
                }
                if (mb_stripos('Akun terhapus', $q) !== false) {
                    $query->orWhere(fn ($sub) => $sub->whereNull('u.id')->whereNotNull('a.actor'));
                }
            });
        }
        $people = User::query()->count();
        $fields = ['a.*', 'u.name'];
        if ($hasUsername) {
            $fields[] = 'u.username';
        }
        $logs = $base->select($fields)->orderByDesc('a.created_at')->orderByDesc('a.id')->paginate(20)->withQueryString();
        foreach ($logs as $entry) {
            [$entry->code,$entry->description] = $catalog[$entry->event] ?? $this->describeActivity($entry->event);
            $entry->who = $entry->username ?? $entry->name ?? ($entry->actor === null ? 'Sistem' : 'Akun terhapus');
            $entry->time = CarbonImmutable::parse($entry->created_at, $zone)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s');
        }
        $users = User::orderBy('name')->get($hasUsername ? ['id', 'name', 'username'] : ['id', 'name']);

        return view('admin.activities',compact('logs','people','types','users'));
    }
}
