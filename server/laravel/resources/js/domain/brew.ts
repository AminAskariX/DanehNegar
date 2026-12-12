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
