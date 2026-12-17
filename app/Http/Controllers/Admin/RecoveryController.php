<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\AdminAccess;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class RecoveryController
{
    private function page(?string $token = null, string $email = '')
    {
        return response()->view('admin.auth.recovery', compact('token','email'))
            ->header('Cache-Control','no-store, private')
            ->header('Referrer-Policy','no-referrer');
    }

    public function requestForm()
    {
        return $this->page();
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email'=>'required|string|email|max:255']);
        $data['is_active'] = true;
        try {
            Password::sendResetLink($data, function (User $user, string $token) {
                $base = rtrim((string)config('app.url'), '/');
                $path = route('admin.recovery.form', ['token'=>$token,'email'=>$user->email], false);
                $link = $base.$path;
                $minutes = (int)config('auth.passwords.'.config('auth.defaults.passwords').'.expire',60);
                $body = "Halo,\n\nGunakan tautan ini untuk membuat kata sandi baru di panel Scriptiva.\n\n".$link
                    ."\n\nTautan berlaku selama ".$minutes." menit dan hanya dapat digunakan sekali."
                    ."\nJika Anda tidak meminta perubahan ini, abaikan email ini. Jangan bagikan tautan kepada siapa pun.\n\nTim Scriptiva";
                Mail::raw($body, function ($mail) use ($user) {
                    $mail->to($user->email)->subject('Atur ulang kata sandi Scriptiva');
                });
                return Password::ResetLinkSent;
            });
        } catch (\Throwable $exception) {
            logger()->error('Pengiriman pemulihan Scriptiva gagal', ['jenis'=>get_class($exception)]);
        }
        return redirect()->route('admin.recovery.request')->with('recovery_sent',true);
    }

    public function resetForm(Request $request, string $token)
    {
        return $this->page($token, (string)$request->string('email'));
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token'=>'required|string|max:256',
            'email'=>'required|string|email|max:255',
            'password'=>'required|string|min:12|max:72|confirmed',
        ]);
        $data['is_active'] = true;
        $status = DB::transaction(function () use ($data) {
            $account = User::where('email',$data['email'])->where('is_active',true)->lockForUpdate()->first();
            if (!$account) return null;
            return Password::reset($data, function (User $user, string $password) {
                $user->password = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->access_version = (int)$user->access_version + 1;
                $user->save();
                AdminAccess::record($user->id,'RESET_USER_PASSWORD');
                event(new PasswordReset($user));
            });
        });
        if ($status !== Password::PasswordReset) {
            return redirect()->route('admin.recovery.request')->withErrors(['email'=>'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }
        return redirect()->route('admin.login')->with('recovery_done','Kata sandi berhasil diperbarui. Silakan masuk kembali.');
    }
}