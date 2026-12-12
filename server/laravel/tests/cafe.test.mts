import test from 'node:test';import assert from 'node:assert/strict';import {quote,cartQuote} from '../resources/js/domain/cafe.ts';
test('exact cost and estimated contribution',()=>assert.deepEqual(quote(100000,1000000,18000,2,1000000,200000),{quantity:36000,coffee:360000,revenue:2000000,other:400000,total:760000,contribution:1240000}));
test('round half up and negative contribution',()=>{assert.equal(quote(2,1,1,1,0,0).coffee,1);assert.equal(quote(2,1,1,1,0,0).contribution,-1)});
test('reject insufficient stock, overflow and invalid quantity',()=>{assert.throws(()=>quote(10,100,11,1,0,0));assert.throws(()=>quote(10,100,1,2,Number.MAX_SAFE_INTEGER,0));assert.throws(()=>quote(10,100,1,0,0,0))});

const line={id:'a',lot_id:'l',dose_mg:1,price_rial:10,extra_rial:2,cups:1};
test('shared lot rounded once for whole cart',()=>{const r=cartQuote([line,{...line,id:'b'}],[{id:'l',quantity_mg:3,value_rial:1}]);assert.equal(r.coffee,1);assert.equal(r.revenue,20);assert.equal(r.total,5)});
test('shared stock aggregated before availability check',()=>assert.throws(()=>cartQuote([line,{...line,id:'b',cups:3}],[{id:'l',quantity_mg:3,value_rial:1}])));
test('duplicate items and overflow rejected',()=>{assert.throws(()=>cartQuote([line,line],[]));assert.throws(()=>cartQuote([{...line,cups:2,price_rial:Number.MAX_SAFE_INTEGER}],[{id:'l',quantity_mg:3,value_rial:1}]))});

test('ingredient stock and exact pooled cost',()=>{const a={...line,ingredients:[{ingredient_id:'milk',quantity:1}]};const lots=[{id:'l',quantity_mg:3,value_rial:1}];const stock=[{id:'milk',quantity:3,value_rial:1}];const r=cartQuote([a,{...a,id:'b'}],lots,stock);assert.equal(r.ingredientCost,1);assert.equal(r.total,6);assert.throws(()=>cartQuote([a,{...a,id:'b',cups:3}],lots,stock));assert.throws(()=>cartQuote([a],lots,[]))});
