<script setup lang="ts">
import {computed,ref,onMounted,watch} from 'vue';
import {Head} from '@inertiajs/vue3';
import {todayTehran,type SalesReport} from '../domain/reports.ts';
const props=defineProps<{workspaceUrl:string;apiBase:string;cafeUrl:string}>();
type Workspace={organization_id:string;organization_name:string|null;branch_id:string;branch_name:string|null;role:string};
type Lot={kind:string;quantity_mg:number;value_rial:number};
type Material={quantity:number;value_rial:number};
type Valuation={total_value_rial:number;coffee_value_rial:number;ingredient_value_rial:number;as_of:string};
const spaces=ref<Workspace[]>([]),index=ref(-1),lots=ref<Lot[]|null>(null),materials=ref<Material[]|null>(null),valuation=ref<Valuation|null>(null),sales=ref<SalesReport|null>(null),errors=ref<string[]>([]),loading=ref(false),loadedAt=ref('');
const workspace=computed(()=>spaces.value[index.value]);
const manager=computed(()=>['owner','manager'].includes(workspace.value?.role??''));
const roles:Record<string,string>={owner:'مالک',manager:'مدیر',roaster:'رستر',barista:'باریستا',viewer:'ناظر'};
const nf=new Intl.NumberFormat('fa-IR',{maximumFractionDigits:3});
const weights=computed(()=>{if(!lots.value)return null;const out={green:0n,roasted:0n};for(const l of lots.value){if(l.kind==='green'||l.kind==='roasted')out[l.kind]+=BigInt(l.quantity_mg)}return out});
function weight(n:bigint){const w=n/1000n,r=n%1000n;return nf.format(w)+(r?'٫'+String(r).padStart(3,'0').replace(/0+$/,'').replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[Number(d)]):'')+' گرم'}
function money(n:number){const v=BigInt(n),a=v<0n?-v:v;return (v<0n?'−':'')+nf.format(a/10n)+(a%10n?'٫'+'۰۱۲۳۴۵۶۷۸۹'[Number(a%10n)]:'')+' تومان'}
const date=(s:string)=>new Intl.DateTimeFormat('fa-IR-u-ca-persian',{timeZone:'Asia/Tehran',dateStyle:'medium',timeStyle:'short'}).format(new Date(s));
async function get<T>(url:string):Promise<T>{const r=await fetch(url,{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'});if(!r.ok)throw Error('HTTP '+r.status);return r.json()}
let seq=0;
async function load(){const g=++seq;const w=workspace.value;lots.value=null;materials.value=null;valuation.value=null;sales.value=null;errors.value=[];loadedAt.value='';loading.value=!!w;if(!w)return;const base=props.apiBase+'/'+encodeURIComponent(w.organization_id)+'/'+encodeURIComponent(w.branch_id);const day=todayTehran();
 const tasks=[get<{lots:Lot[]}>(base+'/lots').then(x=>{if(g===seq)lots.value=x.lots}).catch(()=>{if(g===seq)errors.value.push('موجودی قهوه دریافت نشد.')}),get<{ingredients:Material[]}>(base+'/cafe/ingredients').then(x=>{if(g===seq)materials.value=x.ingredients}).catch(()=>{if(g===seq)errors.value.push('مواد اولیه دریافت نشد.')})];
 if(manager.value)tasks.push(get<Valuation>(base+'/cafe/inventory-valuation').then(x=>{if(g===seq)valuation.value=x}).catch(()=>{if(g===seq)errors.value.push('ارزش موجودی دریافت نشد.')}),get<SalesReport>(base+'/cafe/report?from='+day+'&to='+day).then(x=>{if(g===seq)sales.value=x}).catch(()=>{if(g===seq)errors.value.push('فروش امروز دریافت نشد.')}));
 await Promise.all(tasks);if(g===seq){loading.value=false;loadedAt.value=new Date().toISOString()}
}
watch(index,()=>void load());
onMounted(async()=>{try{spaces.value=(await get<{workspaces:Workspace[]}>(props.apiBase)).workspaces;if(spaces.value.length===1)index.value=0}catch{errors.value=['فضاهای کار دریافت نشد.']}});
</script>
<template>
<Head title="داشبورد | دانه‌نگار"/>
<main class="studio"><h1>داشبورد مرکزی</h1><p class="muted">نمای عملیاتی شعبه؛ ارقام از APIهای مجاز همان شعبه خوانده می‌شوند.</p>
<section class="panel batch-picker"><div class="fields"><label>شعبه داشبورد<select v-model="index" aria-label="شعبه داشبورد"><option :value="-1">انتخاب شعبه</option><option v-for="(w,i) in spaces" :key="i" :value="i">{{w.organization_name||w.organization_id}} / {{w.branch_name||w.branch_id}}</option></select></label><div><p v-if="workspace">نقش: {{roles[workspace.role]}}</p><button :disabled="!workspace||loading" @click="load">به‌روزرسانی داشبورد</button></div></div><p v-if="loading" role="status">در حال دریافت داده‌ها…</p><p v-for="e in errors" :key="e" role="alert" class="error">{{e}}</p><p v-if="loadedAt" class="muted">زمان دریافت: {{date(loadedAt)}} · بخش‌ها مستقل خوانده می‌شوند.</p></section>
<section v-if="workspace" class="panel"><h2>نمای موجودی</h2><div class="dn-dashboard-grid"><article><small>قهوه سبز</small><strong data-testid="dashboard-green">{{weights?weight(weights.green):'—'}}</strong></article><article><small>قهوه رست‌شده</small><strong>{{weights?weight(weights.roasted):'—'}}</strong></article><article><small>اقلام مواد اولیه دارای موجودی</small><strong>{{materials?nf.format(materials.filter(x=>x.quantity>0).length):'—'}}</strong></article><article v-if="manager"><small>ارزش تاریخی کل انبار</small><strong data-testid="dashboard-value">{{valuation?money(valuation.total_value_rial):'—'}}</strong></article></div></section>
<section v-if="workspace&&manager" class="panel"><h2>فروش امروز تهران</h2><div class="dn-dashboard-grid"><article><small>فروش ثبت‌شده</small><strong data-testid="dashboard-sales">{{sales?money(sales.totals.revenue_rial):'—'}}</strong></article><article><small>فنجان</small><strong>{{sales?nf.format(sales.totals.cups):'—'}}</strong></article><article><small>مانده برآوردی فروش</small><strong>{{sales?money(sales.totals.estimated_contribution_rial):'—'}}</strong></article><article><small>هزینه مستقل ضایعات</small><strong>{{sales?.waste?money(sales.waste.total_value_rial):'—'}}</strong></article></div><p class="muted">فروش ثبت‌شده به معنی دریافت وجه نیست؛ مانده برآوردی سود خالص نیست.</p></section>
<section class="panel"><h2>دسترسی سریع</h2><div class="dn-dashboard-grid"><article><a :href="workspaceUrl">عملیات انبار</a><p class="muted">ورود، رست، ترکیب و مصرف</p></article><article><a :href="cafeUrl">صندوق و گزارش کافه</a><p class="muted">منو، مواد اولیه و فروش</p></article></div></section>
<footer>طراحی و برنامه‌نویسی: م. امین عسکری | <a href="https://AminAskariX.ir">AminAskariX.ir</a><br><span dir="ltr">PERSIAN ROOTS. DIGITAL FUTURE.</span><br>ریشه‌های ایرانی، آینده دیجیتال.</footer></main>
</template>