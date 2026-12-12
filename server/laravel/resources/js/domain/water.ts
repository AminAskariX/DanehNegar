export const ions=['calcium','magnesium','bicarbonate','sodium','chloride','sulfate','alkalinity'] as const;
export type Ion=typeof ions[number];
export type Concentrations=Record<Ion,number|null>;
export function metrics(v:Concentrations){
 const ca=v.calcium===null?null:v.calcium*2.497,mg=v.magnesium===null?null:v.magnesium*4.118;
 const alk=v.alkalinity??(v.bicarbonate===null?null:v.bicarbonate*50.04/61.02);
 return {calcium:ca,magnesium:mg,hardness:ca===null||mg===null?null:ca+mg,alkalinity:alk,source:v.alkalinity!==null?'measured':alk===null?null:'bicarbonate_estimate'};
}
export function mix(a:Concentrations,b:Concentrations,percent:number):Concentrations{
 if(!Number.isFinite(percent)||percent<0||percent>100)throw Error('نسبت ترکیب نامعتبر است.');
 return Object.fromEntries(ions.map(k=>[k,percent===100?a[k]:percent===0?b[k]:a[k]===null||b[k]===null?null:a[k]*percent/100+b[k]*(100-percent)/100])) as Concentrations;
}

export function mixAlkalinity(a:Concentrations,b:Concentrations,percent:number){
 if(!Number.isFinite(percent)||percent<0||percent>100)throw Error('نسبت ترکیب نامعتبر است.');
 const x=metrics(a),y=metrics(b);
 if(percent===100)return {value:x.alkalinity,source:x.source};
 if(percent===0)return {value:y.alkalinity,source:y.source};
 if(x.alkalinity===null||y.alkalinity===null)return {value:null,source:null};
 return {value:x.alkalinity*percent/100+y.alkalinity*(100-percent)/100,source:x.source==='measured'&&y.source==='measured'?'measured_inputs':'estimated_inputs'};
}
