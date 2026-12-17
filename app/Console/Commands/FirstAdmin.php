<?php

namespace App\Console\Commands;

use App\Http\Middleware\AdminAccess;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FirstAdmin extends Command
{
    protected $signature = 'scriptiva:first-admin {email}';
    protected $description = 'Aktifkan satu akun yang sudah ada sebagai Super Admin pertama';

    public function handle(): int
    {
        return DB::transaction(function () {
            $user = User::where('email', $this->argument('email'))->lockForUpdate()->firstOrFail();
            if (User::where('role','super_admin')->where('is_active',true)->exists()) {
                $this->error('Super Admin sudah ada.');
                return self::FAILURE;
            }
            $user->forceFill(['role'=>'super_admin','is_active'=>true,'remember_token'=>null])->save();
            AdminAccess::record(null, 'Super Admin pertama via CLI', (string) $user->id);
            $this->info('Super Admin aktif.');
            return self::SUCCESS;
        });
    }
}
