/** Independent, integer-milligram device capture. Timestamps are monotonic elapsed ms. */
export type ScaleSample=Readonly<{elapsedMs:number;weightMg:number}>;
export type ScaleSource='simulator'|'manual'|'bluetooth';
export const MAX_SAMPLES=18000, MAX_DURATION_MS=1800000, MAX_WEIGHT_MG=10000000;
export function validateSample(s:ScaleSample):void{
  if(!Number.isSafeInteger(s.elapsedMs)||s.elapsedMs<0||s.elapsedMs>MAX_DURATION_MS||!Number.isSafeInteger(s.weightMg)||Math.abs(s.weightMg)>MAX_WEIGHT_MG)throw Error('نمونه دستگاه نامعتبر است.');
}
export class ScaleCapture{
  private rows:ScaleSample[]=[];
  private stopped=false;
  readonly source:ScaleSource;
  constructor(source:ScaleSource){if(!['simulator','manual','bluetooth'].includes(source))throw Error('منبع نامعتبر');this.source=source;}
  append(s:ScaleSample):void{
    if(this.stopped)throw Error('ثبت پایان یافته است.');
    validateSample(s);
    if(this.rows.length>=MAX_SAMPLES)throw Error('سقف نمونه‌ها تکمیل شد.');
    const prev=this.rows.at(-1);
    if((!prev&&s.elapsedMs!==0)||(prev&&s.elapsedMs<=prev.elapsedMs))throw Error('ترتیب زمانی نامعتبر است.');
    this.rows.push(Object.freeze({elapsedMs:s.elapsedMs,weightMg:s.weightMg}));
  }
  finish():void{this.stopped=true;}
  get samples():readonly ScaleSample[]{return this.rows.slice();}
}
/** Flow from last full trailing interval, interpolating only across sufficiently close samples. */
export function flowAt(rows:readonly ScaleSample[],windowMs=2000,maxGapMs=1000):number|null{
  if(!Number.isInteger(windowMs)||windowMs<1||!Number.isInteger(maxGapMs)||maxGapMs<1)throw Error('پنجره زمانی نامعتبر');
  if(rows.length<2)return null;
  const last=rows[rows.length-1],target=last.elapsedMs-windowMs;
  if(target<rows[0].elapsedMs)return null;
  for(let i=rows.length-1;i>0;i--){
    const b=rows[i],a=rows[i-1],gap=b.elapsedMs-a.elapsedMs;
    if(gap<=0||gap>maxGapMs)return null;
    if(a.elapsedMs<=target){
      const initial=a.weightMg+(b.weightMg-a.weightMg)*(target-a.elapsedMs)/gap;
      return (last.weightMg-initial)/windowMs; // mg/ms equals g/s
    }
  }
  return null;
}
export function summarize(rows:readonly ScaleSample[]){
  if(!rows.length)return {weightMg:null,netMg:null,durationMs:0,averageFlow:null,flow:null};
  const first=rows[0],last=rows[rows.length-1],netMg=last.weightMg-first.weightMg,durationMs=last.elapsedMs-first.elapsedMs;
  return {weightMg:last.weightMg,netMg,durationMs,averageFlow:durationMs?netMg/durationMs:null,flow:flowAt(rows)};
}
/** Reproducible espresso simulation: initial delay, ramp, then a steady flow. Not device telemetry. */
export function simulatedSample(elapsedMs:number):ScaleSample{
  const t=elapsedMs/1000;
  const mass=t<=3?0:t<=8?0.12*(t-3)**2:3+1.2*(t-8);
  const s={elapsedMs,weightMg:Math.round(mass*1000)};
  validateSample(s);return s;
}
export function captureCsv(source:ScaleSource,rows:readonly ScaleSample[]):string{
  if(!['simulator','manual','bluetooth'].includes(source))throw Error('منبع نامعتبر');
  return 'source,elapsed_ms,weight_mg\r\n'+rows.map(s=>{validateSample(s);return [source,s.elapsedMs,s.weightMg].join(',')}).join('\r\n')+'\r\n';
}
export type ScaleAdapter={source:ScaleSource;start(onSample:(s:ScaleSample)=>void,onError:(e:Error)=>void):void;stop():void};
export class SimulatedScale implements ScaleAdapter{
  readonly source='simulator' as const;
  private timer:ReturnType<typeof setInterval>|null=null;
  start(onSample:(s:ScaleSample)=>void,onError:(e:Error)=>void):void{
    if(this.timer!==null)throw Error('دستگاه فعال است.');
    let start=performance.now(),previous=0;
    onSample(simulatedSample(0));
    this.timer=setInterval(()=>{
      try{
        const elapsed=Math.round(performance.now()-start);
        if(elapsed>MAX_DURATION_MS)throw Error('سقف زمان ثبت تکمیل شد.');
        if(elapsed>previous){previous=elapsed;onSample(simulatedSample(elapsed));}
      }catch(e){this.stop();onError(e instanceof Error?e:Error('خطای ثبت'));}
    },250);
  }
  stop():void{if(this.timer!==null){clearInterval(this.timer);this.timer=null;}}
}


/** Strict import of our own CSV interchange format. Never relabel recorded provenance. */
export function parseCaptureCsv(text:string):{source:ScaleSource;samples:readonly ScaleSample[]}{
  if(new TextEncoder().encode(text).length>1048576)throw Error('فایل بیش از حد بزرگ است.');
  const lines=text.replace(/^\uFEFF/,'').replace(/\r\n/g,'\n').split('\n');
  if(lines.at(-1)==='')lines.pop();
  if(lines[0]!=='source,elapsed_ms,weight_mg'||lines.length<2||lines.length>MAX_SAMPLES+1)throw Error('ساختار فایل ثبت معتبر نیست.');
  let capture:ScaleCapture|null=null;
  for(const line of lines.slice(1)){
    const match=/^(simulator|manual|bluetooth),(0|[1-9]\d{0,6}),(0|-?[1-9]\d{0,7})$/.exec(line);
    if(!match)throw Error('ردیف فایل نامعتبر است.');
    const source=match[1] as ScaleSource;
    if(!capture)capture=new ScaleCapture(source);
    if(capture.source!==source)throw Error('منابع ثبت نباید ترکیب شوند.');
    capture.append({elapsedMs:Number(match[2]),weightMg:Number(match[3])});
  }
  if(!capture)throw Error('فایل خالی است.');
  capture.finish();
  return {source:capture.source,samples:capture.samples};
}
