import {parseSamples,type Sample,type Milestones} from './roast.ts';
export const MAX_ARTISAN_BYTES=8*1024*1024;
type Imported={samples:Sample[];milestones:Milestones;title:string;uuid:string|null;greenG:number|null;roastedG:number|null;unit:'C'|'F';sourceCount:number;discardedCount:number};
const finite=(v:unknown):v is number=>typeof v==='number'&&Number.isFinite(v);
function fail(message:string):never{throw Error(message);}
function celsius(v:unknown,unit:'C'|'F',max:number,optional=false):number|null{
  // Artisan uses -1 as an unavailable channel value. Do not invent BT.
  if(v===null||v===-1){if(optional)return null;return fail('دمای دانه در فایل ناقص است.');}
  if(!finite(v))return fail('دمای نامعتبر در فایل آرتیسان.');
  const c=unit==='F'?(v-32)*5/9:v;
  if(c< -50||c>max)return fail('دمای خارج از محدوده.');
  return Math.round(c*10000)/10000;
}
export function importArtisanJson(text:string):Imported{
  if(new TextEncoder().encode(text).length>MAX_ARTISAN_BYTES)fail('فایل آرتیسان بیش از ۸ مگابایت است.');
  let value:unknown;try{value=JSON.parse(text.replace(/^\uFEFF/,''));}catch{fail('JSON معتبر نیست؛ از File → Export → Artisan JSON استفاده کنید.');}
  if(!value||typeof value!=='object'||Array.isArray(value))fail('ساختار پروفایل آرتیسان نامعتبر است.');
  const p=value as Record<string,unknown>,unit=p.mode;
  if(unit!=='C'&&unit!=='F')fail('واحد دما باید C یا F باشد.');
  const t=p.timex,et=p.temp1,bt=p.temp2,idx=p.timeindex;
  if(!Array.isArray(t)||!Array.isArray(et)||!Array.isArray(bt)||!Array.isArray(idx)||idx.length!==8||t.length<2||t.length>100000||t.length!==et.length||t.length!==bt.length)fail('آرایه‌های زمانی یا دما نامعتبرند.');
  if(t.some((v,i)=>!finite(v)||(i>0&&v<=t[i-1])))fail('زمان نمونه‌ها باید صعودی و معتبر باشد.');
  const charge=idx[0],end=idx[6];
  if(!Number.isInteger(charge)||!Number.isInteger(end)||charge<0||end<=charge||end>=t.length)fail('رویداد CHARGE و DROP معتبر لازم است.');
  const origin=t[charge],duration=Math.round(t[end]-origin);
  if(duration<1||duration>14400)fail('مدت رست خارج از محدوده است.');
  const rows:Sample[]=[];
  // Round to the existing whole-second schema; keep CHARGE and DROP at the endpoints.
  // When samples collide, keep the first observation except that DROP takes precedence.
  for(let i=charge;i<=end;i++){
    const seconds=Math.round(t[i]-origin);
    const bean=celsius(bt[i],unit,500),env=celsius(et[i],unit,600,true);
    const row={seconds,bt:bean!,et:env};
    if(rows.at(-1)?.seconds===seconds){if(i===end&&seconds!==0)rows[rows.length-1]=row;continue;}
    rows.push(row);
  }
  if(rows.length<2||rows.length>10000)fail('تعداد نمونه‌های تبدیل‌شده خارج از محدوده است.');
  const eventIndices=idx as unknown[],sampleTimes=t as number[];
  function event(slot:number):number|null{
    const n=eventIndices[slot];if(n===0||n===-1||n===null)return null;
    if(typeof n!=='number'||!Number.isInteger(n)||n<=charge||n>=end)fail('نقطه عطف خارج از محدوده رست.');
    const elapsed=Math.round(sampleTimes[n]-origin);
    if(elapsed<=0||elapsed>=duration)fail('نقطه عطف در دقت ثانیه‌ای قابل تبدیل نیست.');
    return elapsed;
  }
  const yellow=event(1),firstCrack=event(2);
  if(yellow!==null&&firstCrack!==null&&yellow>=firstCrack)fail('ترتیب نقاط عطف نامعتبر است.');
  const w=p.weight;
  const weight=(i:number):number|null=>{
    if(!Array.isArray(w)||!finite(w[i])||w[i]<=0)return null;
    const factor=w[2]==='g'?1:w[2]==='kg'?1000:w[2]==='lb'?453.59237:w[2]==='oz'?28.349523125:null;
    if(factor===null)return null;
    const g=Math.round(w[i]*factor*1000)/1000;
    return g>0&&g<=100000000?g:null;
  };
  const greenG=weight(0),roastedG=weight(1);
  const title=typeof p.title==='string'?p.title.slice(0,200):'';
  const uuid=typeof p.roastUUID==='string'&&/^[a-f0-9]{32}$/i.test(p.roastUUID)?p.roastUUID.toLowerCase():null;
  // Validate again against the exact editor schema.
  const samples=parseSamples(artisanCsv(rows));
  return {samples,milestones:{yellow,firstCrack,drop:duration},title,uuid,greenG,roastedG,unit,sourceCount:end-charge+1,discardedCount:end-charge+1-samples.length};
}
export function artisanCsv(rows:Sample[]):string{return 'seconds,bt,et\n'+rows.map(r=>[r.seconds,r.bt,r.et??''].join(',')).join('\n');}

/** Native Artisan CSV export: tab-separated metadata, then Time1/Time2/ET/BT/Event. */
export function importArtisanCsv(text:string):Imported{
  if(new TextEncoder().encode(text).length>MAX_ARTISAN_BYTES)fail('فایل آرتیسان بیش از ۸ مگابایت است.');
  const lines=text.replace(/^\uFEFF/,'').replace(/\r\n/g,'\n').split('\n');
  if(lines.at(-1)==='')lines.pop();
  if(lines.length<4||lines.length>100002)fail('تعداد سطرهای CSV نامعتبر است.');
  const meta=lines[0].split('\t'),unit=meta.find(x=>x.startsWith('Unit:'))?.slice(5);
  if(unit!=='C'&&unit!=='F')fail('واحد دمای CSV نامعتبر است.');
  const header=lines[1].split('\t');
  if(header.slice(0,5).join('\t')!=='Time1\tTime2\tET\tBT\tEvent')fail('سرستون CSV بومی آرتیسان نامعتبر است.');
  const times:number[]=[],et:(number|null)[]=[],bt:(number|null)[]=[],idx=[-1,0,0,0,0,0,-1,0];
  const seen=new Set<number>();
  const time=(x:string):number=>{
    // Some official exports round seconds to :60. Interpret numerically, not as wall time.
    const m=/^(\d{1,5}):([0-5]\d|60)$/.exec(x);
    if(!m)return fail('زمان CSV نامعتبر است.');
    return Number(m[1])*60+Number(m[2]);
  };
  const temp=(x:string):number|null=>{
    if(x==='')return null;
    if(!/^-?\d+(?:\.\d+)?$/.test(x)||x.length>32||!finite(Number(x)))return fail('دمای CSV نامعتبر است.');
    return Number(x);
  };
  for(const line of lines.slice(2)){
    const c=line.split('\t');if(c.length<5)fail('ردیف CSV ناقص است.');
    const i=times.length;times.push(time(c[0]));et.push(temp(c[2]));bt.push(temp(c[3]));
    const slot=({'CHARGE':0,'DRY End':1,'FCs':2,'DROP':6} as Record<string,number>)[c[4]];
    if(typeof slot==='number'){
      if(seen.has(slot))fail('رویداد تکراری در CSV.');
      seen.add(slot);idx[slot]=i;
    }
  }
  if(!seen.has(0)||!seen.has(6))fail('رویداد CHARGE و DROP در CSV لازم است.');
  // Check metadata against row markers when present; never infer a missing event.
  for(const [name,slot] of [['CHARGE',0],['DRYe',1],['FCs',2],['DROP',6]] as const){
    const value=meta.find(x=>x.startsWith(name+':'))?.slice(name.length+1);
    if(value&&(!seen.has(slot)||times[idx[slot]]!==time(value)))fail('رویدادهای CSV با سربرگ سازگار نیستند.');
  }
  return importArtisanJson(JSON.stringify({mode:unit,timex:times,temp1:et,temp2:bt,timeindex:idx,title:'Artisan CSV'}));
}
