<script setup lang="ts">
import {computed,onBeforeUnmount,ref,shallowRef} from 'vue';
import {Head} from '@inertiajs/vue3';
import {ScaleCapture,SimulatedScale,summarize,captureCsv,parseCaptureCsv,MAX_SAMPLES,type ScaleSample,type ScaleSource} from '../domain/devices.ts';
import {BluetoothScale,browserBluetooth} from '../domain/bluetooth.ts';
const props=defineProps<{brewUrl:string}>();
const rows=shallowRef<readonly ScaleSample[]>([]),running=ref(false),notice=ref(''),mode=ref<'idle'|'recording'|'finished'>('idle');
let capture:ScaleCapture|null=null,adapter:SimulatedScale|BluetoothScale|null=null;
const source=ref<ScaleSource>('simulator'),imported=ref(false),importing=ref(false);
let importGeneration=0,connectionGeneration=0;
const connecting=ref(false),bluetoothAvailable=ref(Boolean(browserBluetooth()));
const summary=computed(()=>summarize(rows.value));
const nf=new Intl.NumberFormat('fa-IR',{maximumFractionDigits:2});
const fmt=(n:number|null)=>n===null?'—':nf.format(n);
function stop(){connectionGeneration++;connecting.value=false;adapter?.stop();capture?.finish();running.value=false;if(mode.value==='recording')mode.value='finished';}
function accept(s:ScaleSample){capture!.append(s);rows.value=capture!.samples;if(rows.value.length>=MAX_SAMPLES){stop();notice.value='سقف ثبت تکمیل شد.';}}
function failure(e:Error){stop();notice.value=e.message;}
async function connectBluetooth(){
  const port=browserBluetooth();if(!port||running.value||importing.value||connecting.value)return;
  const generation=++connectionGeneration;connecting.value=true;notice.value='';
  const next=new BluetoothScale(port);adapter=next;let started=false;
  await next.start(s=>{
    if(generation!==connectionGeneration)return;
    if(!started){started=true;notice.value='';capture=new ScaleCapture('bluetooth');rows.value=[];source.value='bluetooth';imported.value=false;mode.value='recording';running.value=true;connecting.value=false;}
    accept(s);
  },e=>{if(generation===connectionGeneration)failure(e);},()=>{if(generation===connectionGeneration&&!started)notice.value='متصل؛ در انتظار اولین نمونه وزن.';});
}
function start(){
  if(running.value||importing.value||connecting.value)return;
  source.value='simulator';imported.value=false;
  capture=new ScaleCapture('simulator');adapter=new SimulatedScale();rows.value=[];notice.value='';mode.value='recording';running.value=true;
  try{adapter.start(accept,failure);}
  catch(e){stop();notice.value=e instanceof Error?e.message:'خطای ثبت';}
}
function reset(){if(running.value||importing.value||connecting.value)return;capture=null;rows.value=[];notice.value='';source.value='simulator';imported.value=false;mode.value='idle';}
function download(){
  if(running.value||!rows.value.length)return;
  const url=URL.createObjectURL(new Blob([captureCsv(source.value,rows.value)],{type:'text/csv;charset=utf-8'}));
  const link=document.createElement('a');link.href=url;link.download='danehnegar-'+source.value+'-scale.csv';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
}
async function importFile(event:Event){
  const input=event.target as HTMLInputElement,file=input.files?.[0];input.value='';
  if(!file||running.value||importing.value||connecting.value)return;
  if(file.size>1048576){notice.value='فایل بیش از حد بزرگ است.';return;}
  const generation=++importGeneration;importing.value=true;
  try{
    const parsed=parseCaptureCsv(await file.text());
    if(generation!==importGeneration)return;
    rows.value=parsed.samples;source.value=parsed.source;imported.value=true;capture=null;mode.value='finished';notice.value='فایل برای تحلیل محلی خوانده شد؛ منشأ اعلامی فایل احراز نشده است.';
  }catch(e){if(generation===importGeneration)notice.value=e instanceof Error?e.message:'فایل نامعتبر';}
  finally{if(generation===importGeneration)importing.value=false;}
}
const plot=computed(()=>{
  const all=rows.value;if(!all.length)return '';
  const end=Math.max(1000,all[all.length-1].elapsedMs),peak=Math.max(1000,...all.map(s=>s.weightMg)),low=Math.min(0,...all.map(s=>s.weightMg));
  const stride=Math.max(1,Math.ceil(all.length/900));
  return all.filter((_,i)=>i%stride===0||i===all.length-1).map(s=>[20+560*s.elapsedMs/end,180-155*(s.weightMg-low)/(peak-low)].join(',')).join(' ');
});
onBeforeUnmount(()=>{importGeneration++;stop();});
</script>
<template>
<Head title="تجهیزات | دانه‌نگار"/>
<main class="studio">
<h1>مرکز تجهیزات</h1><p class="muted">Device Hub · ثبت مستقل داده دستگاه‌ها</p>
<section class="panel dn-device-source"><div><h2>{{imported?'بازبینی فایل ثبت':source==='bluetooth'?'ثبت Bluetooth LE':'ترازوی آزمایشی'}}</h2><p v-if="imported" class="muted">منبع اعلامی فایل: {{source}} (احراز نشده)</p><p class="muted">{{imported?'فایل ثبت برای تحلیل محلی بازخوانی شده است.':source==='bluetooth'?'ثبت داده از پروتکل آزمایشی DN Scale.':'شبیه‌ساز نرم‌افزاری؛ هیچ سخت‌افزار واقعی متصل نیست.'}} داده‌ها فقط در این صفحه هستند و موجودی یا سوابق دم‌آوری را تغییر نمی‌دهند.</p></div><span class="dn-device-status" role="status">{{connecting?'در انتظار اتصال یا نمونه':running?'در حال ثبت':mode==='finished'?'ثبت پایان یافت':'آماده'}}</span></section>
<section class="panel">
<div class="dn-dashboard-grid">
<article><small>وزن خالص ثبت‌شده</small><strong data-testid="device-weight">{{fmt(summary.netMg===null?null:summary.netMg/1000)}} گرم</strong></article>
<article><small>زمان سپری‌شده</small><strong data-testid="device-time">{{fmt(summary.durationMs/1000)}} ثانیه</strong></article>
<article><small>نرخ جریان (پنجره ۲ ثانیه)</small><strong data-testid="device-flow">{{fmt(summary.flow)}} گرم/ثانیه</strong></article>
<article><small>میانگین جریان از شروع</small><strong>{{fmt(summary.averageFlow)}} گرم/ثانیه</strong></article>
</div>
<svg class="dn-device-chart" viewBox="0 0 600 200" role="img" aria-label="نمودار وزن ثبت‌شده"><path d="M20 20V180H580" fill="none" stroke="currentColor" opacity=".3"/><polyline :points="plot" fill="none" stroke="var(--accent)" stroke-width="3" vector-effect="non-scaling-stroke"/></svg>
<p class="muted"><span data-testid="device-count">{{nf.format(rows.length)}}</span> نمونه · نرخ جریان در فاصله‌های زمانی نامعتبر نمایش داده نمی‌شود.</p>
<div class="dn-device-actions"><button :disabled="running||importing||connecting" @click="start">شروع شبیه‌سازی</button><button :disabled="!running&&!connecting" @click="stop">پایان ثبت</button><button :disabled="running||importing||connecting||!rows.length" @click="download">دریافت CSV</button><button :disabled="running||importing||connecting||!rows.length" @click="reset">پاک کردن ثبت</button></div>
<label class="dn-device-import">بازخوانی CSV ثبت‌شده<input type="file" accept=".csv,text/csv" :disabled="running||importing||connecting" @change="importFile"></label>
<p v-if="notice" role="alert" class="error">{{notice}}</p>
</section>
<section class="panel"><h2>اتصال به دستگاه واقعی</h2><p class="muted">پروتکل آزمایشی DN Scale v1، فقط دستگاه سازگار با UUID مشخص. اتصال به برندهای تجاری هنوز تأیید نشده است. خروج از صفحه داده ثبت‌نشده را از بین می‌برد.</p><button :disabled="!bluetoothAvailable||running||connecting||importing" @click="connectBluetooth">انتخاب ترازوی Bluetooth</button><p v-if="!bluetoothAvailable" class="muted">Web Bluetooth در این مرورگر یا محیط امن در دسترس نیست.</p><a :href="props.brewUrl">رفتن به استودیو دم‌آوری</a></section>
<footer>طراحی و برنامه‌نویسی: م. امین عسکری | <a href="https://AminAskariX.ir">AminAskariX.ir</a><br><span dir="ltr">PERSIAN ROOTS. DIGITAL FUTURE.</span><br>ریشه‌های ایرانی، آینده دیجیتال.</footer>
</main></template>
