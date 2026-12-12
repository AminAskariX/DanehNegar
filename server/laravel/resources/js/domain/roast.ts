export type Sample = {seconds:number;bt:number;et:number|null};
export type Milestones = {yellow:number|null;firstCrack:number|null;drop:number};
export function number(input:string):number {
  const s=input.trim().replace(/[۰-۹]/g,c=>String(c.charCodeAt(0)-1776)).replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-1632)).replace(/٫/g,'.');
  if(!/^-?\d+(?:\.\d+)?$/.test(s)||s.length>20)throw new Error('عدد معتبر وارد کنید.');
  const n=Number(s);if(!Number.isFinite(n))throw new Error('عدد نامعتبر');return n;
}
export function parseSamples(text:string):Sample[]{
  if(text.length>1000000)throw new Error('فایل بیش از حد بزرگ است.');
  const lines=text.trim().split(/\r?\n/);
  if(/^seconds,bt,et$/i.test(lines[0]?.trim()??''))lines.shift();
  if(lines.length<2||lines.length>10000)throw new Error('بین ۲ تا ۱۰۰۰۰ نمونه لازم است.');
  const rows=lines.map((line,i)=>{
    const cells=line.split(',');
    if(cells.length!==3)throw new Error('ردیف '+(i+1)+' باید سه ستون داشته باشد.');
    const seconds=number(cells[0]),bt=number(cells[1]),et=cells[2].trim()===''?null:number(cells[2]);
    if(seconds<0||seconds>14400||!Number.isInteger(seconds)||bt< -50||bt>500||(et!==null&&(et< -50||et>600)))throw new Error('نمونه خارج از بازه است.');
    return {seconds,bt,et};
  });
  if(rows[0].seconds!==0||rows.some((r,i)=>i>0&&r.seconds<=rows[i-1].seconds))throw new Error('زمان باید از صفر شروع و صعودی یکتا باشد.');
  return rows;
}
/** Endpoint slope over a trailing window, with linear interpolation at window boundary. */
export function rateOfRise(samples:Sample[],windowSeconds=30):(number|null)[]{
  if(!Number.isFinite(windowSeconds)||windowSeconds<=0)throw new Error('پنجره زمانی نامعتبر است.');
  let j=0;
  return samples.map((s,i)=>{
    const target=s.seconds-windowSeconds;if(target<samples[0].seconds)return null;
    while(j+1<i&&samples[j+1].seconds<=target)j++;
    const a=samples[j],b=samples[j+1];
    if(!b||b.seconds-a.seconds>windowSeconds)return null;
    const t=a.bt+(b.bt-a.bt)*(target-a.seconds)/(b.seconds-a.seconds);
    return (s.bt-t)*60/windowSeconds;
  });
}
export function analyze(samples:Sample[],m:Milestones,green:number,roasted:number){
  const max=samples.at(-1)?.seconds??0;
  if(!Number.isFinite(green)||!Number.isFinite(roasted)||green<=0||roasted<=0||roasted>green)throw new Error('وزن ورودی و خروجی معتبر نیست.');
  if(!Number.isInteger(m.drop)||m.drop<=0||m.drop>max)throw new Error('زمان تخلیه معتبر نیست.');
  if([m.yellow,m.firstCrack].some(v=>v!==null&&(!Number.isInteger(v)||v<=0||v>=m.drop))||(m.yellow!==null&&m.firstCrack!==null&&m.yellow>=m.firstCrack))throw new Error('ترتیب نقاط عطف نامعتبر است.');
  const used=samples.filter(s=>s.seconds<=m.drop);
  if(used.length<2)throw new Error('نمونه کافی پیش از تخلیه وجود ندارد.');
  const dev=m.firstCrack===null?null:m.drop-m.firstCrack;
  return {lossPercent:(green-roasted)/green*100,duration:m.drop,developmentSeconds:dev,dtr:dev===null?null:dev/m.drop*100,
    dryingSeconds:m.yellow,maillardSeconds:m.yellow===null||m.firstCrack===null?null:m.firstCrack-m.yellow,
    peakBT:Math.max(...used.map(s=>s.bt)),ror:rateOfRise(used)};
}


/** Observed local minimum with a falling and rising neighbor. Not a sensor-calibrated event. */
export function turningPoint(rows:Sample[]):Sample|null {
  for(let i=1;i<rows.length-1;i++){
    if(rows[i-1].bt<=rows[i].bt)continue;
    let j=i;while(j+1<rows.length&&rows[j+1].bt===rows[i].bt)j++;
    if(j+1<rows.length&&rows[j+1].bt>rows[i].bt)return rows[i];
    i=j;
  }
  return null;
}
export function interpolateBT(rows:Sample[],seconds:number,maxGap=30):number|null{
  if(!Number.isFinite(seconds)||!Number.isFinite(maxGap)||maxGap<=0||!rows.length||seconds<rows[0].seconds||seconds>rows.at(-1)!.seconds)return null;
  let lo=0,hi=rows.length-1;
  while(lo<=hi){const mid=(lo+hi)>>1;const r=rows[mid];if(r.seconds===seconds)return r.bt;if(r.seconds<seconds)lo=mid+1;else hi=mid-1}
  const a=rows[hi],b=rows[lo];if(!a||!b||b.seconds-a.seconds>maxGap)return null;
  return a.bt+(b.bt-a.bt)*(seconds-a.seconds)/(b.seconds-a.seconds);
}
/** Compare equally spaced elapsed-time samples, not normalized roast progress. */
export function compareProfiles(a:Sample[],b:Sample[],step=5,maxGap=30){
  if(!Number.isInteger(step)||step<1||step>60)throw Error('Invalid comparison step');
  const end=Math.min(a.at(-1)?.seconds??0,b.at(-1)?.seconds??0);
  let count=0,sum=0,squares=0,maxAbs=0,total=0;
  for(let t=0;t<=end;t+=step){total++;const x=interpolateBT(a,t,maxGap),y=interpolateBT(b,t,maxGap);if(x===null||y===null)continue;const d=x-y;count++;sum+=d;squares+=d*d;maxAbs=Math.max(maxAbs,Math.abs(d))}
  return {count,total,coverage:total?count/total:0,meanDelta:count?sum/count:null,rmse:count?Math.sqrt(squares/count):null,maxAbs:count?maxAbs:null};
}
