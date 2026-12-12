const MAX=9007199254740991n;
export function quote(stock:number,value:number,dose:number,cups:number,price:number,extra:number){
 for(const n of [stock,value,dose,cups,price,extra])if(!Number.isSafeInteger(n)||n<0)throw Error('مقدار نامعتبر');
 if(dose<1||cups<1||cups>1000)throw Error('تعداد یا دوز نامعتبر');
 const quantity=BigInt(dose)*BigInt(cups),s=BigInt(stock);
 if(quantity>s||s===0n)throw Error('موجودی ناکافی است.');
 const coffee=(BigInt(value)*quantity*2n+s)/(2n*s);
 const revenue=BigInt(price)*BigInt(cups),other=BigInt(extra)*BigInt(cups),total=coffee+other;
 if([quantity,coffee,revenue,other,total].some(n=>n>MAX))throw Error('مبلغ خارج از بازه است.');
 return {quantity:Number(quantity),coffee:Number(coffee),revenue:Number(revenue),other:Number(other),total:Number(total),contribution:Number(revenue-total)};
}

export type CartLine={id:string;lot_id:string;dose_mg:number;price_rial:number;extra_rial:number;cups:number;ingredients?:{ingredient_id:string;quantity:number}[]};
export function cartQuote(lines:CartLine[],lots:{id:string;quantity_mg:number;value_rial:number}[],ingredients:{id:string;quantity:number;value_rial:number}[]=[]){
 if(!lines.length||lines.length>30)throw Error('سبد نامعتبر است.');
 const seen=new Set<string>(),groups=new Map<string,bigint>();const materials=new Map<string,bigint>();let cups=0,revenue=0n,other=0n,coffee=0n,quantity=0n,ingredientCost=0n;
 for(const l of lines){
  if(seen.has(l.id)||![l.dose_mg,l.price_rial,l.extra_rial,l.cups].every(n=>Number.isSafeInteger(n)&&n>=0)||l.dose_mg<1||l.cups<1)throw Error('ردیف نامعتبر است.');
  seen.add(l.id);cups+=l.cups;if(cups>1000)throw Error('حداکثر ۱۰۰۰ فنجان در سفارش.');
  const q=BigInt(l.dose_mg)*BigInt(l.cups);groups.set(l.lot_id,(groups.get(l.lot_id)??0n)+q);quantity+=q;
  for(const r of l.ingredients??[]){if(!Number.isSafeInteger(r.quantity)||r.quantity<1)throw Error('مقدار ماده نامعتبر است.');materials.set(r.ingredient_id,(materials.get(r.ingredient_id)??0n)+BigInt(r.quantity)*BigInt(l.cups))}
  revenue+=BigInt(l.price_rial)*BigInt(l.cups);other+=BigInt(l.extra_rial)*BigInt(l.cups);
 }
 for(const [id,q] of groups){const l=lots.find(x=>x.id===id);if(!l||!Number.isSafeInteger(l.quantity_mg)||!Number.isSafeInteger(l.value_rial)||l.value_rial<0||l.quantity_mg<=0||q>BigInt(l.quantity_mg))throw Error('موجودی مجموع سبد کافی نیست.');
  const s=BigInt(l.quantity_mg);coffee+=(BigInt(l.value_rial)*q*2n+s)/(2n*s);
 }
 for(const [id,q] of materials){const l=ingredients.find(x=>x.id===id);if(!l||!Number.isSafeInteger(l.quantity)||!Number.isSafeInteger(l.value_rial)||l.value_rial<0||l.quantity<=0||q>BigInt(l.quantity))throw Error('موجودی مواد اولیه کافی نیست.');const s=BigInt(l.quantity);ingredientCost+=(BigInt(l.value_rial)*q*2n+s)/(2n*s);}
 const total=coffee+ingredientCost+other;if([quantity,revenue,other,coffee,ingredientCost,total].some(n=>n>MAX))throw Error('مبلغ خارج از بازه است.');
 return {cups,ingredientCost:Number(ingredientCost),quantity:Number(quantity),revenue:Number(revenue),coffee:Number(coffee),other:Number(other),total:Number(total),contribution:Number(revenue-total)};
}
