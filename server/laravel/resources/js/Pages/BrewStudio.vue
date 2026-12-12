<script setup lang="ts">
import {computed,ref} from 'vue';
import {Head} from '@inertiajs/vue3';
import {number} from '../domain/roast.ts';
import {brewMetrics} from '../domain/brew.ts';
defineProps<{workspaceUrl:string}>();
const method=ref('espresso'),dose=ref(''),water=ref(''),beverage=ref(''),tds=ref(''),seconds=ref(''),temp=ref('');
function example(){if(method.value==='espresso'){dose.value='18';water.value='';beverage.value='36';tds.value='10';seconds.value='30';temp.value='93'}else{dose.value='15';water.value='250';beverage.value='220';tds.value='1.3';seconds.value='180';temp.value='94'}}
const result=computed(()=>{if(!dose.value.trim()||!beverage.value.trim())return {data:null,error:''};try{const opt=(s:string)=>s.trim()?number(s):null;return {data:brewMetrics({doseG:number(dose.value),waterG:opt(water.value),beverageG:number(beverage.value),tdsPercent:opt(tds.value),seconds:opt(seconds.value),temperatureC:opt(temp.value)}),error:''}}catch(e){return {data:null,error:e instanceof Error?e.message:'داده نامعتبر'}}});
const nf=new Intl.NumberFormat('fa-IR',{maximumFractionDigits:2});const fmt=(n:number|null)=>n===null?'—':nf.format(n);
</script>
<template>
<Head title="استودیو دم‌آوری | دانه‌نگار"/>
<main class="studio"><header><a :href="workspaceUrl">بازگشت به فضای کار</a><span>DANEHNEGAR / BREW STUDIO</span></header>
<h1>استودیو دم‌آوری</h1><p class="muted">ابزار محاسبه تخصصی؛ داده‌ها در این مرحله فقط در حافظه صفحه‌اند و موجودی را تغییر نمی‌دهند.</p>
<div class="layout"><section class="panel"><h2>پارامترهای دم‌آوری</h2><label>روش دم‌آوری<select v-model="method"><option value="espresso">اسپرسو</option><option value="filter">فیلتری</option><option value="immersion">غوطه‌وری</option></select></label><button class="example" @click="example">بارگذاری نمونه آموزشی</button>
<div class="fields"><label>دوز خشک (گرم)<input v-model="dose" inputmode="decimal"></label><label>آب ورودی (گرم، اختیاری)<input v-model="water" inputmode="decimal"></label><label>وزن نوشیدنی (گرم)<input v-model="beverage" inputmode="decimal"></label><label>TDS (درصد، اختیاری)<input v-model="tds" inputmode="decimal" placeholder="مثلاً ۱٫۳"></label><label>زمان کل (ثانیه، اختیاری)<input v-model="seconds" inputmode="numeric"></label><label>دمای آب (°C، اختیاری)<input v-model="temp" inputmode="decimal"></label></div><p v-if="result.error" class="error" role="alert">{{result.error}}</p></section>
<section class="panel"><h2>نتیجه عصاره‌گیری</h2><template v-if="result.data"><div class="brew-results"><article><small>نسبت دوز به نوشیدنی</small><strong>۱ : {{fmt(result.data.beverageRatio)}}</strong></article><article><small>نسبت دوز به آب ورودی</small><strong>{{result.data.waterRatio===null?'—':'۱ : '+fmt(result.data.waterRatio)}}</strong></article><article><small>بازده عصاره‌گیری (EY)</small><strong data-testid="ey">{{fmt(result.data.extractionYield)}}<span v-if="result.data.extractionYield!==null">٪</span></strong></article><article><small>مواد جامد محلول (گرم)</small><strong>{{fmt(result.data.dissolvedSolidsG)}}</strong></article><article><small>میانگین خروجی (گرم/ثانیه)</small><strong>{{fmt(result.data.averageFlow)}}</strong></article></div><p class="muted">EY = وزن نوشیدنی × TDS (%) ÷ دوز خشک. این محاسبه تقریبی است و برای غوطه‌وری، مایع باقی‌مانده در بستر را لحاظ نمی‌کند. TDS باید اندازه‌گیری شود؛ کیفیت حسی از این عدد به تنهایی مشخص نمی‌شود.</p></template><p v-else class="muted">دوز و وزن نوشیدنی معتبر وارد کنید.</p></section></div>
<footer>طراحی و برنامه‌نویسی: م. امین عسکری | <a href="https://AminAskariX.ir">AminAskariX.ir</a><br><span dir="ltr">PERSIAN ROOTS. DIGITAL FUTURE.</span><br>ریشه‌های ایرانی، آینده دیجیتال.</footer></main>
</template>
