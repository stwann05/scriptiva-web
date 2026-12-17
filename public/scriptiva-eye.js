(() => {
 if (window.scriptivaEye) return;
 window.scriptivaEye=true;
 const style=document.createElement('style');
 style.textContent='.sv-pass{position:relative;display:block;width:100%}.sv-pass input{width:100%;padding-right:3rem!important}.sv-pass input::-ms-reveal{display:none}.sv-eye{position:absolute;right:3px;top:50%;transform:translateY(-50%);width:40px;height:100%;max-height:42px;display:grid;place-items:center;color:#233657;cursor:pointer;background:transparent;border:0;border-radius:10px}.sv-eye:hover{color:#012fa7;background:#edf4ff}.sv-eye:focus-visible{outline:2px solid #012fa7}';
 document.head.append(style);
 const scan=()=>{
  document.querySelectorAll('input[type=password]').forEach(input=>{
   if(input.closest('.sv-pass'))return;
   const wrap=document.createElement('span'),btn=document.createElement('button');
   wrap.className='sv-pass';btn.type='button';btn.className='sv-eye';
   input.before(wrap);wrap.append(input,btn);
   const render=visible=>{
    input.type=visible?'text':'password';
    btn.title=visible?'Sembunyikan kata sandi':'Tampilkan kata sandi';
    btn.setAttribute('aria-label',btn.title);
    btn.innerHTML='<svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/>'+(visible?'<path d="M3 3L21 21"/>':'')+'</svg>';
   };
   render(false);
   btn.addEventListener('click',e=>{e.preventDefault();render(input.type==='password')});
   input.form?.addEventListener('submit',()=>render(false));
   input.form?.addEventListener('reset',()=>render(false));
  });
 };
 scan();
 new MutationObserver(changes=>{if(changes.some(c=>c.addedNodes.length))scan()}).observe(document.body,{subtree:true,childList:true});
})();