// DanehNegar server workspace — independent of the browser-only prototype.
export function fixedInteger(input, scale, min=0) {
  if(![0,1,2,3].includes(scale)) throw Error('مقیاس نامعتبر');
  const value=String(input).trim().replace(/[۰-۹]/g,c=>String(c.charCodeAt(0)-1776)).replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-1632)).replace(/٫/g,'.');
  if(value.length>32||!/^\d+(?:\.\d+)?$/.test(value)) throw Error('عدد معتبر و بدون جداکننده هزارگان وارد کنید.');
  const [a,b='']=value.split('.');
  if(b.length>scale) throw Error('تعداد ارقام اعشار بیش از حد مجاز است.');
  const n=BigInt(a)*10n**BigInt(scale)+BigInt((b+'0'.repeat(scale)).slice(0,scale)||'0');
  if(n>BigInt(Number.MAX_SAFE_INTEGER)||n<BigInt(min)) throw Error('مقدار خارج از بازه مجاز است.');
  return Number(n);
}
export function operationPayload(action,data) {
  const name=()=>{const s=String(data.name??'').trim();if(!s||new TextEncoder().encode(s).length>800)throw Error('نام معتبر وارد کنید.');return s};
  const id=v=>{if(typeof v!=='string'||!/^[A-Za-z0-9_-]{1,128}$/.test(v))throw Error('محموله معتبر انتخاب کنید.');return v};
  const g=v=>fixedInteger(v,3,1),t=v=>fixedInteger(v,1);
  if(action==='receive'){if(!['green','roasted'].includes(data.kind))throw Error('نوع دانه نامعتبر');return {name:name(),kind:data.kind,quantity_mg:g(data.weight),value_rial:t(data.cost)}}
  if(action==='roast'){const input=g(data.input),output=g(data.output);if(output>input)throw Error('وزن خروجی بیشتر از ورودی است.');return {name:name(),lot:id(data.lot),input_mg:input,output_mg:output,extra_rial:t(data.cost)}}
  if(action==='blend'){if(!Array.isArray(data.parts))throw Error('اجزای ترکیب نامعتبر');const components=data.parts.filter(p=>String(p.weight??'').trim()!=='').map(p=>({lot:id(p.lot),quantity_mg:fixedInteger(p.weight,3)})).filter(p=>p.quantity_mg>0);if(components.length<2||components.length>30||new Set(components.map(p=>p.lot)).size!==components.length)throw Error('۲ تا ۳۰ جزء متفاوت انتخاب کنید.');return {name:name(),components,extra_rial:t(data.cost)}}
  if(['brew','waste'].includes(action))return {lot:id(data.lot),quantity_mg:g(data.weight)};
  throw Error('عملیات نامعتبر');
}
export function availableActions(role){const roles={owner:['receive','roast','blend','brew','waste'],manager:['receive','roast','blend','brew','waste'],roaster:['roast','blend'],barista:['brew','waste'],viewer:[]};return Object.hasOwn(roles,role)?roles[role]:[]}
const label={receive:'ورود دانه',roast:'ثبت رست',blend:'تولید ترکیب',brew:'مصرف دم‌آوری',waste:'ثبت ضایعات'};
const roles={owner:'مالک',manager:'مدیر',roaster:'رستر',barista:'باریستا',viewer:'ناظر'};
export function exactDisplay(value,scale){const x=BigInt(value),div=10n**BigInt(scale),tail=(x%div).toString().padStart(scale,'0').replace(/0+$/,'');return new Intl.NumberFormat('fa-IR').format(x/div)+(tail?'٫'+tail.replace(/\d/g,c=>'۰۱۲۳۴۵۶۷۸۹'[Number(c)]):'')}
const h=(tag,attrs={},...children)=>{const el=document.createElement(tag);for(const [k,v] of Object.entries(attrs)){if(k==='class')el.className=v;else if(k==='on')Object.entries(v).forEach(([ev,fn])=>el.addEventListener(ev,fn));else if(v!==false&&v!==null)el.setAttribute(k,v===true?'':String(v))}for(const child of children.flat())if(child!==undefined&&child!==null)el.append(child instanceof Node?child:document.createTextNode(String(child)));return el};
function boot(root){
 const base=root.dataset.apiBase.replace(/\/$/,'');const token=root.dataset.csrf;
 const status=document.querySelector('#dn-status'),nav=document.querySelector('#dn-workspaces'),body=document.querySelector('#dn-content');
 let workspaces=[],active=null,lots=[],generation=0,pending=null,busy=false,action=null,stale=false;
 const tell=(message,error=false)=>{status.textContent=message;status.dataset.error=String(error)};
 const endpoint=()=>base+'/'+encodeURIComponent(active.organization_id)+'/'+encodeURIComponent(active.branch_id);
 async function api(url,body){let r;try{r=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json',...(body?{'Content-Type':'application/json','X-CSRF-TOKEN':token}:{})},...(body?{method:'POST',body:JSON.stringify(body)}:{})})}catch{const e=Error('ارتباط قطع است؛ نتیجه عملیات مشخص نیست.');e.uncertain=true;throw e}let data;try{data=await r.json()}catch{const e=Error('پاسخ معتبر دریافت نشد.');e.uncertain=Boolean(body);throw e}if(!r.ok){const e=Error(r.status===401||r.status===419?'نشست منقضی شده است؛ قبل از ثبت دوباره، نتیجه عملیات را بررسی کنید.':data.message||'خطا در درخواست.');e.uncertain=[429,500,502,503,504].includes(r.status);throw e}return data}
 const key=w=>JSON.stringify([w.organization_id,w.branch_id]);
 function selectWorkspace(w){if(busy||pending)return;active=w;action=null;lots=[];stale=false;const g=++generation;renderNav();body.replaceChildren(h('p',{class:'empty'},'در حال دریافت موجودی…'));tell('');api(endpoint()+'/lots').then(data=>{if(g!==generation)return;lots=data.lots;render()}).catch(e=>{if(g===generation){tell(e.message,true);body.replaceChildren(h('button',{on:{click:()=>selectWorkspace(w)}},'تلاش دوباره'))}})}
 function renderNav(){nav.replaceChildren(...workspaces.map(w=>h('button',{class:key(w)===key(active??{})?'selected':'',disabled:busy||Boolean(pending),on:{click:()=>selectWorkspace(w)}},(w.organization_name||w.organization_id)+' / '+(w.branch_name||w.branch_id)+' · '+(roles[w.role]??w.role))));document.querySelector('.logout').disabled=busy||Boolean(pending);const manage=document.querySelector('#dn-manage');if(manage){manage.hidden=busy||Boolean(pending)||active?.role!=='owner';if(active)manage.href=root.dataset.manageBase+'/'+encodeURIComponent(active.organization_id)+'/manage'}}
 function numberLabel(title,name,placeholder='۰',def=''){return h('label',{},title,h('input',{name,inputmode:'decimal',placeholder,required:true,value:def,autocomplete:'off',maxlength:32}))}
 function nameField(){return h('label',{},'نام محموله یا بچ',h('input',{name:'name',required:true,maxlength:200}))}
 function choice(title,name,options){return h('label',{},title,h('select',{name,required:true},...options.map(([v,t])=>h('option',{value:v},t))))}
 function candidates(kind){return lots.filter(l=>l.quantity_mg>0&&(!kind||l.kind===kind))}
 function lotChoice(kind){return choice('محموله','lot',candidates(kind).map(l=>[l.id,l.name+' · '+exactDisplay(l.quantity_mg,3)+' گرم']))}
 function renderForm(){if(!availableActions(active.role).length)return h('p',{class:'notice'},'دسترسی این فضا فقط مشاهده است.');if(!action)return h('p',{class:'empty'},'یکی از عملیات را انتخاب کنید.');const fields=[];let eligible=true;
 if(action==='receive')fields.push(nameField(),choice('نوع دانه','kind',[['green','سبز'],['roasted','رست‌شده']]),numberLabel('وزن (گرم)','weight'),numberLabel('بهای کل (تومان)','cost'));
 if(action==='roast'){eligible=candidates('green').length>0;fields.push(nameField(),lotChoice('green'),numberLabel('وزن ورودی (گرم)','input'),numberLabel('وزن خروجی (گرم)','output'),numberLabel('هزینه تولید (تومان)','cost','۰','۰'))}
 if(action==='blend'){const ls=candidates('roasted');eligible=ls.length>=2;fields.push(nameField(),numberLabel('هزینه تولید (تومان)','cost','۰','۰'),h('div',{class:'wide parts'},...ls.map(l=>h('label',{},l.name+' · '+exactDisplay(l.quantity_mg,3)+' گرم',h('input',{'data-lot':l.id,inputmode:'decimal',placeholder:'۰',autocomplete:'off',maxlength:32})))))}
 if(['brew','waste'].includes(action)){const kind=action==='brew'?'roasted':null;eligible=candidates(kind).length>0;fields.push(lotChoice(kind),numberLabel('وزن مصرف (گرم)','weight'))}
 if(!eligible)return h('p',{class:'empty'},'موجودی مناسب برای این عملیات وجود ندارد.');
 const form=h('form',{class:'operation-form'},...fields,h('button',{type:'submit',class:'primary wide'},'ثبت '+label[action]));form.addEventListener('submit',ev=>{ev.preventDefault();if(busy||pending)return;try{const data=Object.fromEntries(new FormData(form));data.parts=[...form.querySelectorAll('[data-lot]')].map(i=>({lot:i.dataset.lot,weight:i.value}));const payload=operationPayload(action,data);if(!globalThis.crypto?.randomUUID)throw Error('برای ثبت امن از HTTPS یا localhost استفاده کنید.');pending={url:endpoint()+'/operations',body:{operation_id:crypto.randomUUID(),action,payload},uncertain:false};submit()}catch(e){tell(e.message,true)}});return form;
 }
 async function submit(){if(busy||!pending)return;busy=true;tell('');render();let committed=false;try{await api(pending.url,pending.body);committed=true;pending=null;action=null;const data=await api(endpoint()+'/lots');lots=data.lots;tell('عملیات ثبت شد.')}catch(e){if(committed){tell('عملیات ثبت شد، ولی دریافت موجودی جدید ناموفق بود. صفحه را تازه کنید.',true);lots=[];stale=true}else{if(e.uncertain)pending.uncertain=true;if(!pending.uncertain)pending=null;tell(e.message,true)}}finally{busy=false;render()}}
 function render(){renderNav();const summary=['green','roasted'].map(kind=>{const mg=lots.filter(l=>l.kind===kind).reduce((a,l)=>a+BigInt(l.quantity_mg),0n);return h('article',{class:'metric'},h('small',{},kind==='green'?'دانه سبز':'دانه رست‌شده'),h('strong',{},exactDisplay(mg,6)+' کیلوگرم'))});const value=lots.reduce((a,l)=>a+BigInt(l.value_rial),0n);summary.push(h('article',{class:'metric'},h('small',{},'ارزش موجودی'),h('strong',{},exactDisplay(value,1)+' تومان')));
 const tabs=h('div',{class:'actions'},...availableActions(active.role).map(a=>h('button',{disabled:stale||busy||Boolean(pending),class:a===action?'selected':'',on:{click:()=>{action=a;render()}}},label[a])));
 const table=h('table',{},h('thead',{},h('tr',{},...['نام','نوع','وزن (گرم)','ارزش (تومان)'].map(t=>h('th',{scope:'col'},t)))),h('tbody',{},...lots.map(l=>h('tr',{},h('td',{},l.name),h('td',{},l.kind==='green'?'سبز':'رست‌شده'),h('td',{},exactDisplay(l.quantity_mg,3)),h('td',{},exactDisplay(l.value_rial,1))))));
 const panel=stale?h('p',{class:'notice'},'موجودی نامشخص است؛ صفحه را تازه کنید.'):pending?h('div',{class:'notice'},h('p',{},busy?'در حال ارسال عملیات…':'نتیجه عملیات نامشخص است. برای جلوگیری از ثبت تکراری، همان شناسه دوباره ارسال می‌شود. در صورت خطای نشست، شناسه را برای بررسی ثبت کنید.'),h('code',{dir:'ltr'},pending.body.operation_id),h('button',{disabled:busy,class:'primary',on:{click:submit}},'ارسال مجدد همان عملیات')):renderForm();
 body.replaceChildren(h('h1',{},'نمای کلی انبار'),h('p',{class:'muted'},'فضای کار '+(active.branch_name||active.branch_id)+' · '+(roles[active.role]??active.role)),stale?h('p',{class:'notice'},'مانده جدید دریافت نشده است.'):h('div',{class:'metrics'},summary),h('section',{class:'panel'},h('h2',{},'عملیات'),tabs,panel),h('section',{class:'panel'},h('h2',{},'محموله‌ها'),lots.length?h('div',{class:'table-scroll'},table):h('p',{class:'empty'},'داده قابل نمایش وجود ندارد.')));
 }
 window.addEventListener('beforeunload',e=>{if(pending){e.preventDefault();e.returnValue='';}});
 document.querySelector('#dn-date').textContent=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{timeZone:'Asia/Tehran',dateStyle:'full'}).format(new Date());
 api(base).then(data=>{workspaces=data.workspaces;if(workspaces.length)selectWorkspace(workspaces[0]);else{tell('فضای کار فعالی برای این حساب تعریف نشده است.');body.replaceChildren()}}).catch(e=>tell(e.message,true));
}
if(typeof document!=='undefined'){const root=document.querySelector('#dn-root');if(root)boot(root)}
