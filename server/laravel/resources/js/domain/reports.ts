export type Range={from:string;to:string};
export type SalesTotals={receipts:number;cups:number;revenue_rial:number;coffee_cost_rial:number;ingredient_cost_rial:number;estimated_other_rial:number;estimated_total_cost_rial:number;estimated_contribution_rial:number};
export type SalesReport=Range&{waste?:{coffee_value_rial:number;ingredient_value_rial:number;coffee_records:number;ingredient_records:number;total_value_rial:number};totals:SalesTotals;days:(SalesTotals&{date:string})[];top_menu_versions:{menu_id:string;name:string;cups:number;revenue_rial:number}[]};
const gregorian=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Tehran',calendar:'gregory',numberingSystem:'latn',year:'numeric',month:'2-digit',day:'2-digit'});
const persian=new Intl.DateTimeFormat('en-US',{timeZone:'Asia/Tehran',calendar:'persian',numberingSystem:'latn',year:'numeric',month:'numeric',day:'numeric'});
function parts(f:Intl.DateTimeFormat,d:Date){const p=f.formatToParts(d);return ['year','month','day'].map(k=>p.find(x=>x.type===k)!.value)}
export function todayTehran(now=new Date()){return parts(gregorian,now).join('-')}
function dayDate(s:string){if(!/^\d{4}-\d{2}-\d{2}$/.test(s))throw Error('تاریخ نامعتبر');const d=new Date(s+'T12:00:00Z');if(!Number.isFinite(d.getTime())||d.toISOString().slice(0,10)!==s)throw Error('تاریخ نامعتبر');return d;}
function shift(s:string,n:number){const d=dayDate(s);d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10)}
function monthStart(s:string){const d=Number(parts(persian,dayDate(s))[2]);if(!Number.isInteger(d)||d<1||d>31)throw Error('تقویم شمسی پشتیبانی نمی‌شود');return shift(s,1-d)}
export function reportRange(preset:'today'|'month'|'previous',now=new Date()):Range{
 const today=todayTehran(now);if(preset==='today')return {from:today,to:today};
 const start=monthStart(today);if(preset==='month')return {from:start,to:today};
 const end=shift(start,-1);return {from:monthStart(end),to:end};
}
const fields=['receipts','cups','revenue_rial','coffee_cost_rial','ingredient_cost_rial','estimated_other_rial','estimated_total_cost_rial','estimated_contribution_rial'] as const;
function csvCell(v:string|number){let s=String(v);if(typeof v==='string'&&/^[\s\uFEFF]*[=+\-@\t\r\n]/u.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"'}
export function reportCsv(r:SalesReport,kind:'daily'|'products'){
 const rows:(string|number)[][]=kind==='daily'?[['date_gregorian','date_jalali',...fields],...r.days.map(d=>[d.date,parts(persian,dayDate(d.date)).join('/'),...fields.map(f=>d[f])]),['TOTAL',r.from+' / '+r.to,...fields.map(f=>r.totals[f])]]:[['menu_version_id','name','cups','revenue_rial'],...r.top_menu_versions.map(m=>[m.menu_id,m.name,m.cups,m.revenue_rial])];
 return '\uFEFF'+rows.map(row=>row.map(csvCell).join(',')).join('\r\n')+'\r\n';
}
