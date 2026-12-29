<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\AdminAccess;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController
{
    public function dashboard(Request $request)
    {
        if ($request->user()->role !== 'telemarketing' || ! AdminAccess::allows($request->user()->role, 'admin.consultations.index') || AdminAccess::allows($request->user()->role, 'admin.webinars.index') || AdminAccess::canViewWebsiteVisitors($request->user()->role)) {
            return app()->call([app(DashboardController::class), '__invoke']);
        }

        return view('admin.tele-dashboard', [
            'total' => Consultation::count(),
            'fresh' => Consultation::where('status', 'baru')->count(),
            'active' => Consultation::where('status', 'berjalan')->count(),
            'today' => Consultation::where('created_at', '>=', now('Asia/Jakarta')->startOfDay()->setTimezone(config('app.timezone')))->count(),
        ]);
    }

    public function show(Request $request)
    {
        $pending = $request->session()->get('profile_email');
        $me = $request->user();
        if (! $pending || $pending['id'] !== $me->id || $pending['until'] <= time() || $pending['version'] !== (int) $me->access_version) {
            $request->session()->forget('profile_email');
            $pending = null;
        }

        return view('admin.profile', compact('me', 'pending'));
    }

    private function current(Request $request): User
    {
        $me = User::lockForUpdate()->findOrFail($request->user()->id);
        abort_unless($me->is_active && (int) $me->access_version === (int) $request->session()->get('admin_version'), 403);

        return $me;
    }

    private function renew(Request $request, User $me)
    {
        $request->session()->forget('profile_email');
        $request->session()->regenerate(true);
        $request->session()->put('admin_version', (int) $me->access_version);
    }

    public function save(Request $request)
    {
        $me = $request->user();
        $request->validate([
            'section' => 'required|in:identity,email,password',
            'current_password' => 'required|string|current_password:web',
        ], ['current_password.current_password' => 'Kata sandi saat ini salah.']);
        if ($request->section === 'email') {
            $address = $request->validate(['email' => 'required|string|email|max:255|unique:users,email'])['email'];
            $code = (string) random_int(100000, 999999);
            try {
                Mail::raw('Kode verifikasi untuk perubahan email Scriptiva Anda adalah '.$code.".\nBerlaku 10 menit. Jangan berikan kode ini kepada siapa pun.",
                    fn ($mail) => $mail->to($address)->subject('Verifikasi email baru Scriptiva'));
            } catch (\Throwable $e) {
                logger()->error('Verifikasi email profil gagal', ['type' => get_class($e)]);

                return back()->withErrors(['email' => 'Pengiriman gagal. Periksa konfigurasi email Scriptiva.']);
            }
            $request->session()->put('profile_email', [
                'id' => $me->id, 'version' => (int) $me->access_version, 'email' => $address,
                'hash' => Hash::make($code), 'until' => time() + 600, 'tries' => 5,
            ]);

            return redirect()->route('admin.profile.show')->with('status', 'Periksa email baru dan masukkan kode verifikasi di bawah.');
        }
        if ($request->section === 'identity') {
            if (is_string($request->input('username'))) {
                $request->merge(['username' => strtolower(trim($request->input('username')))]);
            }
            $data = $request->validate([
                'name' => 'required|string|max:100',
                'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[a-z0-9][a-z0-9._-]*$/D', Rule::unique('users', 'username')->ignore($me)],
            ]);
            DB::transaction(function () use ($request, $data) {
                $user = $this->current($request);
                $user->name = $data['name'];
                $user->username = $data['username'];
                $user->save();
                AdminAccess::record($user->id, 'profile.saved');
            });

            return back()->with('status', 'Profil berhasil disimpan.');
        }
        $data = $request->validate(['password' => 'required|string|min:12|max:72|confirmed|different:current_password']);
        $user = DB::transaction(function () use ($request, $data) {
            $user = $this->current($request);
            Password::deleteToken($user);
            $user->password = Hash::make($data['password']);
            $user->setRememberToken(Str::random(60));
            $user->access_version++;
            $user->save();
            AdminAccess::record($user->id, 'profile.password');

            return $user;
        });
        $this->renew($request, $user);

        return back()->with('status', 'Kata sandi telah diganti. Perangkat lain perlu masuk kembali.');
    }

    public function verify(Request $request)
    {
        $pending = $request->session()->get('profile_email');
        if (! $pending || $pending['id'] !== $request->user()->id || $pending['until'] <= time() || $pending['tries'] < 1) {
            $request->session()->forget('profile_email');

            return back()->withErrors(['otp' => 'Minta kode verifikasi baru.']);
        }
        $code = $request->validate(['otp' => 'required|string|digits:6'])['otp'];
        if (! Hash::check($code, $pending['hash'])) {
            $pending['tries']--;
            if ($pending['tries']) {
                $request->session()->put('profile_email', $pending);
            } else {
                $request->session()->forget('profile_email');
            }

            return back()->withErrors(['otp' => 'Kode salah. Sisa percobaan '.$pending['tries'].'.']);
        }
        $user = DB::transaction(function () use ($request, $pending) {
            $user = $this->current($request);
            abort_unless((int) $user->access_version === $pending['version'], 403);
            if (User::where('email', $pending['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
            }
            Password::deleteToken($user);
            $user->email = $pending['email'];
            Password::deleteToken($user);
            $user->email_verified_at = now();
            $user->setRememberToken(Str::random(60));
            $user->access_version++;
            $user->save();
            AdminAccess::record($user->id, 'profile.email');

            return $user;
        });
        $this->renew($request, $user);

        return redirect()->route('admin.profile.show')->with('status','Email terverifikasi. Gunakan email baru untuk pemulihan akun.');
    }
}
