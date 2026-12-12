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
