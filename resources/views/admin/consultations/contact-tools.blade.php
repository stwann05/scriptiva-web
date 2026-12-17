@php
    $svEmail = trim((string)$consultation->email);
    $svPhone = $consultation->whatsapp ?? $consultation->phone ?? $consultation->whatsapp_number ?? $consultation->wa ?? '';
@endphp
<style>
#sv-contact{width:100%;flex:1 0 100%;color:#233657;min-width:0;overflow-wrap:anywhere}
#sv-contact .sv-row{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
#sv-contact h2{font-size:18px;font-weight:700;margin-bottom:12px}
#sv-contact .sv-action{display:inline-flex;align-items:center;justify-content:center;cursor:pointer;padding:10px 17px;border-radius:24px;border:1px solid #c4d5ec;background:white;color:#012fa7;font-size:14px;font-weight:600}
#sv-contact .sv-blue{background:#012fa7;color:white;border-color:#012fa7}
#sv-contact .sv-green{background:#087953;color:white;border-color:#087953}
#sv-contact [hidden]{display:none!important}
#sv-contact button:disabled{opacity:.6;cursor:wait}
#sv-contact p{font-size:14px;margin:10px 0}
#sv-contact label{display:block;margin:15px 0 5px;font-weight:600}
#sv-contact .sv-compose{border-top:1px solid #e1e9f5;margin-top:18px;padding-top:12px}
#sv-contact textarea,#sv-contact input{width:100%;border:1px solid #b5c9e4;padding:12px;border-radius:12px}
#sv-contact textarea{resize:vertical;margin-bottom:12px}

#sv-contact summary{list-style:none;gap:9px}
#sv-contact summary::-webkit-details-marker{display:none}
#sv-contact details{position:relative}
#sv-contact details[open] summary svg{transform:rotate(180deg)}
#sv-contact .choices{position:absolute;left:0;top:calc(100% + 5px);width:192px;padding:5px;border:1px solid #dce4ef;background:white;border-radius:14px;box-shadow:0 8px 26px #23365724;z-index:30}
#sv-contact .choices>*{display:block;text-align:left;width:100%;padding:10px;border-radius:9px;font-size:14px;cursor:pointer;color:#233657}
#sv-contact .choices>*:hover,#sv-contact .choices>*:focus-visible{background:#edf4ff}
#sv-feedback:empty{display:none}
@media(max-width:620px){#sv-contact .sv-action{padding:10px 12px}#sv-contact .choices{position:static;width:100%;box-shadow:none;margin-top:6px}}
</style>
<section id="sv-contact" hidden data-number="{{ $svPhone }}" data-email="{{ $svEmail }}">
    <div class="sv-row">
        <details id="sv-wa" hidden>
            <summary class="sv-action sv-green">WhatsApp <svg aria-hidden="true" width="14" height="14" viewBox="0 0 16 16"><path d="M3 6l5 5 5-5" fill="none" stroke="currentColor" stroke-width="2"/></svg></summary>
            <div class="choices">
                <a id="sv-web" target="_blank" rel="noopener noreferrer">WhatsApp Web</a>
                <a id="sv-desktop">WhatsApp Desktop</a>
                <button type="button" id="sv-copy">Salin nomor</button>
            </div>
        </details>
        @if (filter_var($svEmail,FILTER_VALIDATE_EMAIL))
            <button type="button" class="sv-action" id="sv-write" aria-expanded="false">Kirim email</button>
        @endif
    </div>
    <p id="sv-feedback" role="status"></p>
    <input id="sv-number" readonly aria-label="Nomor WhatsApp klien" hidden>
    @if (filter_var($svEmail,FILTER_VALIDATE_EMAIL))
    <form class="sv-compose" method="POST" action="{{ route('admin.consultations.email',$consultation) }}" @if (!$errors->contact->any()) hidden @endif>
        @csrf
        <input type="hidden" name="recipient_stamp" value="{{ hash_hmac('sha256',$consultation->id.'|'.$svEmail,config('app.key')) }}">
        <p>Kepada <strong>{{ $consultation->name }} &lt;{{ $svEmail }}&gt;</strong></p>
        @foreach ($errors->contact->all() as $note)
            <p role="alert" style="color:#a7192b">{{ $note }}</p>
        @endforeach
        <label for="sv-subject">Subjek</label>
        <input id="sv-subject" required maxlength="160" name="mail_subject" value="{{ old('mail_subject','Tindak lanjut konsultasi Scriptiva') }}">
        <label for="sv-text">Isi email</label>
        <textarea id="sv-text" required maxlength="6000" name="mail_body" rows="8" placeholder="Tulis balasan untuk klien">{{ old('mail_body') }}</textarea>
        <div class="sv-row">
            <button type="submit" class="sv-action sv-blue">Kirim sekarang</button>
            <button type="button" class="sv-action" id="sv-close">Tutup</button>
        </div>
    </form>
    @endif
</section>
<script>
(()=>{
 const box=document.getElementById('sv-contact');
 const get=id=>document.getElementById('sv-'+id);
 const form=box.querySelector('form');

 const links=Array.from(document.links).filter(l=>!box.contains(l));
 const text=l=>l.textContent.trim().toLowerCase().replace(/\s+/g,' ');
 const wa=links.find(l=>text(l)==='chat whatsapp') || links.find(l=>['wa.me','web.whatsapp.com','api.whatsapp.com'].includes(l.hostname)&&text(l).includes('whatsapp'));
 const mail=links.find(l=>text(l)==='kirim email');
 const first=wa||mail;
 if(first && !first.closest('form'))first.before(box);
 const menu=get('wa');
 const url=wa?new URL(wa.href):null;
 let phone=(url?.searchParams.get('phone') || (wa?.hostname==='wa.me'?url.pathname.slice(1):'') || box.dataset.number).replace(/\D/g,'');
 if(phone.startsWith('0'))phone='62'+phone.slice(1);
 else if(phone.startsWith('8')&&phone.length<=12)phone='62'+phone;
 if(/^[1-9]\d{7,14}$/.test(phone)){
   const args=new URLSearchParams({phone});
   if(url?.searchParams.get('text'))args.set('text',url.searchParams.get('text'));
   const query=args.toString().replace(/\+/g,'%20');
   get('desktop').href='whatsapp://send?'+query;
   get('web').href='https://web.whatsapp.com/send?'+query;
   menu.hidden=false;
   wa?.remove();
   document.addEventListener('click',e=>{if(!menu.contains(e.target))menu.open=false});
   menu.addEventListener('keydown',e=>{if(e.key==='Escape'){menu.open=false;menu.querySelector('summary').focus()}});
   for(const a of menu.querySelectorAll('a'))a.onclick=()=>{menu.open=false};
   get('copy').onclick=async()=>{
     menu.open=false;
     const field=get('number');
     field.value='+'+phone;
     let copied=false;
     try{await navigator.clipboard.writeText(field.value);copied=true}catch{
       field.hidden=false;field.select();
       try{copied=document.execCommand('copy')}catch{}
     }
     field.hidden=copied;
     get('feedback').textContent=copied?'Nomor disalin.':'Tekan Ctrl+C untuk menyalin nomor.';
     if(copied)setTimeout(()=>get('feedback').textContent='',2400);
   };
 }
 box.hidden=!form&&menu.hidden;
 if(form){
   mail?.remove();
   const toggle=show=>{
     form.hidden=!show;
     get('write').setAttribute('aria-expanded',String(show));
     if(show){menu.open=false;get('text').focus()}else get('write').focus();
   };
   get('write').onclick=()=>toggle(form.hidden);
   get('close').onclick=()=>toggle(false);
   if(!form.hidden)toggle(true);
   form.onsubmit=e=>{
     if(!confirm('Kirim email ini ke '+box.dataset.email+'?')){e.preventDefault();return}
     const btn=form.querySelector('[type=submit]');
     btn.disabled=true;btn.textContent='Mengirim…';
   };
 }
})();
</script>