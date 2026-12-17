<?php

namespace App\Console\Commands;

use App\Http\Middleware\AdminAccess;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SetupTeam extends Command
{
    protected $signature = 'scriptiva:team {total=4}';
    protected $description = 'Tambahkan Supervisor dan Telemarketing setelah aktivasi Super Admin pertama';

    public function handle(): int
    {
        $total = (int) $this->argument('total');
        if ($total < 3 || $total > 5 || User::where('is_active',true)->count() !== 1 ||
            !User::where('is_active',true)->where('role','super_admin')->exists()) {
            $this->error('Pilih total 3 sampai 5. Hanya Super Admin pertama yang boleh aktif saat penyiapan awal.');
            return self::FAILURE;
        }
        $accounts = [];
        for ($i = 2; $i <= $total; $i++) {
            $role = $i === 2 ? 'supervisor' : 'telemarketing';
            $this->info("Akun $i • ".AdminAccess::ROLES[$role]);
            $name = trim((string) $this->ask('Nama'));
            $email = strtolower(trim((string) $this->ask('Email')));
            $password = $this->secret('Kata sandi unik, minimal 12 karakter');
            $validator = Validator::make(compact('name','email','password'), [
                'name'=>'required|string|max:100',
                'email'=>'required|email|max:255|unique:users,email',
                'password'=>'required|string|min:12|max:72',
            ]);
            if ($validator->fails() || isset($accounts[$email]) || $password !== $this->secret('Ulangi kata sandi')) {
                $this->error('Data tidak valid, email ganda atau sandi tidak cocok. Tidak ada akun tambahan yang disimpan.');
                return self::FAILURE;
            }
            $account = new User();
            $account->forceFill(compact('name','email','password','role') + ['is_active'=>true]);
            $accounts[$email] = $account;
        }
        DB::transaction(function () use ($accounts) {
            foreach ($accounts as $account) {
                $account->save();
                AdminAccess::record(null, 'CLI • '.$account->role, (string) $account->id);
            }
        });
        $this->info('Tim berhasil ditambahkan.');
        return self::SUCCESS;
    }
}
