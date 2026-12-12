import test from 'node:test';import assert from 'node:assert/strict';import {ions,metrics,mix,mixAlkalinity,type Concentrations} from '../resources/js/domain/water.ts';
const a={...Object.fromEntries(ions.map(k=>[k,null])),calcium:40,magnesium:12,bicarbonate:61.02} as Concentrations;
const zero=Object.fromEntries(ions.map(k=>[k,0])) as Concentrations;
test('hardness and bicarbonate equivalents',()=>{assert.ok(Math.abs(metrics(a).hardness!-149.296)<1e-8);assert.ok(Math.abs(metrics(a).alkalinity!-50.04)<1e-8)});
test('unknown is not zero; measured zero wins',()=>{assert.equal(metrics({...a,magnesium:null}).hardness,null);assert.equal(metrics({...a,alkalinity:0}).alkalinity,0)});
test('volume weighted mixing respects unknowns and endpoint fractions',()=>{assert.equal(mix(a,zero,50).calcium,20);assert.equal(mix(a,zero,50).sodium,null);assert.deepEqual(mix(a,zero,0),zero);assert.deepEqual(mix(a,zero,100),a);assert.throws(()=>mix(a,zero,101))});

test('blend alkalinity retains measured inputs instead of replacing with bicarbonate estimates',()=>{const r=mixAlkalinity({...a,alkalinity:100},a,50);assert.ok(Math.abs(r.value!-75.02)<1e-8);assert.equal(r.source,'estimated_inputs');assert.equal(mixAlkalinity({...a,alkalinity:100},zero,50).value,50);assert.equal(mixAlkalinity(a,{...a,bicarbonate:null},50).value,null)});
