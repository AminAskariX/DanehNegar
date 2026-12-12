export type BrewInput={doseG:number;waterG:number|null;beverageG:number;tdsPercent:number|null;seconds:number|null;temperatureC:number|null};
export type BrewMetrics={beverageRatio:number;waterRatio:number|null;extractionYield:number|null;dissolvedSolidsG:number|null;averageFlow:number|null};
export function brewMetrics(i:BrewInput):BrewMetrics{
  const valid=(n:number,min:number,max:number)=>Number.isFinite(n)&&n>=min&&n<=max;
  if(!valid(i.doseG,0.001,100000)||!valid(i.beverageG,0.001,1000000))throw Error('وزن دوز و نوشیدنی معتبر نیست.');
  if(i.waterG!==null&&!valid(i.waterG,0.001,1000000))throw Error('وزن آب معتبر نیست.');
  if(i.tdsPercent!==null&&!valid(i.tdsPercent,0,100))throw Error('TDS باید بین صفر و صد درصد باشد.');
  if(i.seconds!==null&&(!valid(i.seconds,1,86400)||!Number.isInteger(i.seconds)))throw Error('زمان دم‌آوری معتبر نیست.');
  if(i.temperatureC!==null&&!valid(i.temperatureC,0,100))throw Error('دمای آب باید بین صفر تا صد درجه سلسیوس باشد.');
  const solids=i.tdsPercent===null?null:i.beverageG*i.tdsPercent/100;
  const ey=solids===null?null:solids/i.doseG*100;
  if(ey!==null&&ey>100+1e-9)throw Error('بازده محاسبه‌شده بیش از صد درصد است؛ واحدها و اندازه‌گیری TDS را بررسی کنید.');
  return {beverageRatio:i.beverageG/i.doseG,waterRatio:i.waterG===null?null:i.waterG/i.doseG,extractionYield:ey===null?null:Math.min(100,ey),dissolvedSolidsG:solids,averageFlow:i.seconds===null?null:i.beverageG/i.seconds};
}


/** Exact conversion of a localized decimal string into bounded integer storage units. */
export function scaledMeasurement(text:string,scale:0|1|2|3,max:number,min=0):number{
  const s=text.trim().replace(/[۰-۹]/g,c=>String(c.charCodeAt(0)-1776)).replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-1632)).replace(/٫/g,'.');
  if(s.length>32||!/^\d+(?:\.\d+)?$/.test(s))throw Error('عدد معتبر وارد کنید.');
  const [whole,fraction='']=s.split('.');
  if(fraction.length>scale)throw Error('دقت اعشار بیش از حد مجاز است.');
  const n=BigInt(whole)*10n**BigInt(scale)+BigInt((fraction+'0'.repeat(scale)).slice(0,scale)||'0');
  if(n<BigInt(min)||n>BigInt(max))throw Error('عدد خارج از بازه است.');
  return Number(n);
}
export function brewPayload(i:{method:string;water:string;beverage:string;tds:string;seconds:string;temp:string;notes:string}){
  const opt=(s:string,scale:0|2|3,max:number,min=0)=>s.trim()?scaledMeasurement(s,scale,max,min):null;
  if(!['espresso','filter','immersion'].includes(i.method))throw Error('روش دم‌آوری نامعتبر است.');
  if(new TextEncoder().encode(i.notes).length>2000)throw Error('یادداشت بیش از حد طولانی است.');
  return {method:i.method,water_mg:opt(i.water,3,1000000000,1),beverage_mg:scaledMeasurement(i.beverage,3,1000000000,1),tds_bp:opt(i.tds,2,10000),seconds:opt(i.seconds,0,86400,1),temperature_centi:opt(i.temp,2,10000),notes:i.notes.trim()};
}
