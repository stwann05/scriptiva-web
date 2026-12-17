<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\AdminAccess;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class ConsultationEmailController
{
    public function __invoke(Request $request, Consultation $consultation)
    {
        $actor = $request->user();
        abort_unless($actor->is_active && in_array($actor->role,['super_admin','supervisor','telemarketing'],true),403);
        $data = $request->validateWithBag('contact',[
            'mail_subject'=>['required','string','max:160','not_regex:/[\r\n]/'],
            'mail_body'=>'required|string|max:6000',
            'recipient_stamp'=>'required|string',
        ]);
        $to = trim((string)$consultation->email);
        $redirect = fn()=>redirect()->route('admin.consultations.show',$consultation);
        $fail = fn($message)=>$redirect()->withErrors(['mail_body'=>$message],'contact')
            ->withInput($request->only('mail_subject','mail_body'));
        if (!filter_var($to,FILTER_VALIDATE_EMAIL) ||
            !hash_equals(hash_hmac('sha256',$consultation->id.'|'.$to,config('app.key')),$data['recipient_stamp'])) {
            return $fail('Alamat tujuan berubah atau tidak valid. Periksa kembali email klien.');
        }
        if (config('mail.mailers.'.config('mail.default').'.transport') !== 'smtp') {
            return $fail('Pengiriman belum aktif. Periksa konfigurasi SMTP.');
        }
        $key='consult-reply:'.hash('sha256',serialize([$consultation->id,$to,$data['mail_subject'],$data['mail_body']]));
        if (!Cache::add($key,1,120)) {
            return $fail('Pesan yang sama baru diproses. Periksa folder Terkirim sebelum mencoba lagi.');
        }
        $accepted=false;
        try {
            $accepted=(bool) Mail::raw($data['mail_body'],function ($message) use ($to,$data) {
                $message->to($to)->subject($data['mail_subject']);
            });
        } catch (\Throwable $error) {
            logger()->error('SMTP konsultasi belum terkonfirmasi',['id'=>$consultation->id,'jenis'=>get_class($error)]);
        }
        try {
            AdminAccess::record($actor->id,$accepted?'mail.accepted':'mail.failed',(string)$consultation->id);
        } catch (\Throwable $error) {
            logger()->warning('Log balasan konsultasi gagal disimpan',['id'=>$consultation->id]);
        }
        if (!$accepted) return $fail('Pengiriman belum terkonfirmasi. Cek Gmail Terkirim dan konfigurasi SMTP sebelum mengulang.');
        return $redirect()->with('status','Server SMTP menerima pesan untuk '.$to.'. Periksa Gmail untuk pemberitahuan jika pengiriman gagal.');
    }
}