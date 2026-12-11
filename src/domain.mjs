export const VERSION = 2;
const fail = message => { throw new Error(message); };
const n = (v,name,min=0) => Number.isSafeInteger(v)&&v>=min?v:fail(name+' نامعتبر است');
const str = (v,name) => typeof v==='string'&&v.trim()&&v.length<=200?v.trim():fail(name+' نامعتبر است');
const idOf = v => {const id=str(v,'شناسه');if(id!==v)fail('شناسه باید بدون فاصله اضافی باشد');return id};
const date = v => typeof v==='string'&&Number.isFinite(Date.parse(v))&&new Date(v).toISOString()===v?v:fail('زمان نامعتبر است');
const add=(a,b)=>n(a+b,'جمع');
export function allocate(cost,part,whole){n(cost,'هزینه');n(part,'وزن',1);n(whole,'موجودی',1);if(part>whole)fail('موجودی کافی نیست');return Number((BigInt(cost)*BigInt(part)*2n+BigInt(whole))/(BigInt(whole)*2n))}
export const empty=()=>({version:VERSION,events:[]});
export const jalali=v=>new Intl.DateTimeFormat('fa-IR-u-ca-persian',{timeZone:'Asia/Tehran',year:'numeric',month:'long',day:'numeric'}).format(new Date(v));
export const fmt=v=>new Intl.NumberFormat('fa-IR',{maximumFractionDigits:2}).format(v);
export function migrate(state){
 if(!state||![1,VERSION].includes(state.version)||!Array.isArray(state.events)||state.events.length>100000)fail('ساختار نسخه پشتیبان معتبر نیست');
 if(state.version===1&&state.events.some(e=>!['receive','roast','brew','quality'].includes(e?.type)))fail('رویداد ناسازگار با نسخه یک');
 return {version:VERSION,events:state.events};
}
export function project(input){
 const state=migrate(input),lots=new Map(),ids=new Set(),roasts=[],brews=[],quality=[],blends=[],waste=[],ledger=[];
 function movement(e,lot,grams,cost,direction){ledger.push({event:e.id,at:e.at,type:e.type,lot:lot.id,name:lot.name,direction,grams,cost,balance:lot.grams,balanceCost:lot.cost})}
 function consume(e,lot,grams){if(!lot||grams>lot.grams)fail('موجودی کافی نیست');const cost=allocate(lot.cost,grams,lot.grams);lot.grams-=grams;lot.cost-=cost;movement(e,lot,grams,cost,'out');return cost}
 function produce(e,data){const lot={id:e.id,...data,at:e.at};lots.set(e.id,lot);movement(e,lot,lot.grams,lot.cost,'in');return lot}
 for(const e of state.events){
  if(!e||typeof e!=='object'||Array.isArray(e))fail('رویداد نامعتبر است');
  const id=idOf(e.id);if(ids.has(id))fail('شناسه تکراری');ids.add(id);date(e.at);
  if(e.type==='receive'){
   if(!['green','roasted'].includes(e.kind))fail('نوع دانه نامعتبر است');
   produce(e,{name:str(e.name,'نام دانه'),origin:str(e.origin,'خاستگاه'),kind:e.kind,grams:n(e.grams,'وزن',1),cost:n(e.cost,'هزینه'),parents:[]});
  }else if(e.type==='roast'){
   const lot=lots.get(e.lot);if(!lot||lot.kind!=='green')fail('دانه سبز معتبر نیست');
   const input=n(e.input,'ورودی',1),output=n(e.output,'خروجی',1),extra=n(e.extra,'هزینه رست');
   if(output>input)fail('وزن خروجی بیشتر از ورودی است');
   const name=str(e.name,'نام بچ'),profile=str(e.profile,'پروفایل');
   const cost=add(consume(e,lot,input),extra);
   produce(e,{name,origin:lot.origin,kind:'roasted',grams:output,cost,parents:[{lot:lot.id,grams:input}]});
   roasts.push({...e,name,profile,loss:(input-output)/input*100,cost});
  }else if(e.type==='blend'){
   const name=str(e.name,'نام ترکیب');if(!Array.isArray(e.components)||e.components.length<2||e.components.length>30)fail('ترکیب باید ۲ تا ۳۰ جزء داشته باشد');
   const used=new Set();let grams=0,cost=n(e.extra,'هزینه تولید');const parents=[];
   for(const c of e.components){const lot=lots.get(c?.lot);if(!lot||lot.kind!=='roasted'||used.has(lot.id))fail('جزء تکراری یا دانه رست‌شده نامعتبر است');used.add(lot.id);const g=n(c.grams,'وزن جزء',1);grams=add(grams,g);cost=add(cost,consume(e,lot,g));parents.push({lot:lot.id,grams:g});}
   produce(e,{name,origin:'ترکیبی',kind:'roasted',grams,cost,parents});blends.push({...e,name,grams,cost});
  }else if(e.type==='brew'){
   const lot=lots.get(e.lot);if(!lot||lot.kind!=='roasted')fail('دانه رست‌شده معتبر نیست');
   const dose=n(e.dose,'دوز',1),yieldG=n(e.yield,'خروجی',1);n(e.seconds,'زمان',1);str(e.method,'روش');
   const cost=consume(e,lot,dose);brews.push({...e,cost,ratio:yieldG/dose});
  }else if(e.type==='waste'){
   const lot=lots.get(e.lot);if(!lot)fail('محموله معتبر نیست');const grams=n(e.grams,'وزن ضایعات',1),reason=str(e.reason,'علت');
   waste.push({...e,reason,cost:consume(e,lot,grams)});
  }else if(e.type==='quality'){
   if(!lots.has(e.lot))fail('بچ معتبر نیست');n(e.score10,'امتیاز');if(e.score10>1000)fail('امتیاز باید بین صفر تا صد باشد');str(e.notes,'یادداشت');quality.push(e);
  }else fail('نوع رویداد ناشناخته');
 }
 const result={lots:[...lots.values()],roasts,brews,quality,blends,waste,ledger};totals(result);return result;
}
export function append(state,event){const s=migrate(state);const next={version:VERSION,events:[...s.events,event]};project(next);return next}
export function totals(p){return p.lots.reduce((a,l)=>({green:add(a.green,l.kind==='green'?l.grams:0),roasted:add(a.roasted,l.kind==='roasted'?l.grams:0),value:add(a.value,l.cost)}),{green:0,roasted:0,value:0})}
export function lineage(p,lotId){const map=new Map(p.lots.map(l=>[l.id,l]));if(!map.has(lotId))fail('بچ معتبر نیست');const seen=new Set(),result=[],pending=[lotId];while(pending.length){const id=pending.pop();if(seen.has(id))continue;seen.add(id);const lot=map.get(id);result.push(lot);for(const parent of lot.parents)pending.push(parent.lot)}return result}
export function parseInteger(value){const s=String(value).trim().replace(/[۰-۹]/g,c=>String(c.charCodeAt(0)-1776)).replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-1632));if(!/^(?:\d+|\d{1,3}(?:[٬,]\d{3})+)$/.test(s))fail('عدد صحیح معتبر وارد کنید');return n(Number(s.replace(/[٬,]/g,'')),'عدد')}
