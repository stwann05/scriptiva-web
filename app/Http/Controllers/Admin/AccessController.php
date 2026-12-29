<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\AdminAccess;
use App\Models\AdminRole;
use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\WebinarInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessController
{
    public function index()
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);

        return view('admin.access.index', [
            'roles' => AdminRole::orderBy('name')->get(),
            'groups' => AdminPermissions::GROUPS,
            'senderId' => DB::table('webinar_mail_settings')->where('id', 1)->value('sender_user_id'),
            'senders' => User::where('is_active', true)->orderBy('name')->get()->filter(fn ($u) => WebinarInvoice::eligible($u)),
            'from' => config('webinar_mail.from_address'),
            'smtpReady' => WebinarInvoice::configured(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        $data = $request->validate(['custom_role' => 'required|string|max:60|regex:/^[\pL\pN][\pL\pN ._-]*$/u']);
        DB::transaction(function () use ($request, $data) {
            $r = AdminPermissions::createCustom($data['custom_role']);
            AdminAccess::record($request->user()->id, 'Role dibuat', $r->key);
        });

        return back()->with('status', 'Role baru dibuat tanpa akses modul. Pilih izin di bawah.');
    }

    public function update(Request $request, AdminRole $role)
    {
        abort_unless($request->user()->role === 'super_admin' && $role->key !== 'super_admin', 403);
        $data = $request->validate(['permissions' => 'nullable|array', 'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_keys(AdminPermissions::catalog()))]]);
        $permissions = AdminPermissions::normalize($data['permissions'] ?? []);
        DB::transaction(function () use ($request, $role, $permissions) {
            $locked = AdminRole::lockForUpdate()->findOrFail($role->key);
            $locked->permissions = $permissions;
            $locked->save();
            if ($locked->wasChanged('permissions')) {
                User::where('role', $role->key)->update(['remember_token' => null, 'access_version' => DB::raw('access_version + 1')]);
                AdminAccess::record($request->user()->id, 'Izin role diperbarui', $role->key);
            }
        });

        return back()->with('status', 'Izin tersimpan. Pengguna role ini perlu masuk kembali jika izin berubah.');
    }

    public function sender(Request $request)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        $data = $request->validate(['sender_user_id' => 'nullable|integer|exists:users,id']);
        $id = $data['sender_user_id'] ?? null;
        if ($id !== null) {
            $user = User::findOrFail($id);
            if (! WebinarInvoice::eligible($user) || ! WebinarInvoice::matchingEmail($user)) {
                throw ValidationException::withMessages(['sender_user_id' => 'Pilih akun aktif berizin pengelolaan webinar yang emailnya sesuai WEBINAR_MAIL_FROM_ADDRESS.']);
            }
        }
        DB::table('webinar_mail_settings')->where('id', 1)->update(['sender_user_id' => $id, 'updated_at' => now()]);
        AdminAccess::record($request->user()->id, 'Pengirim webinar diperbarui', $id === null ? null : (string) $id);

        return back()->with('status','Pengaturan pengirim disimpan.');
    }
}
