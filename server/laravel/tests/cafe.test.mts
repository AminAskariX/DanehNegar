import test from 'node:test';import assert from 'node:assert/strict';import {quote} from '../resources/js/domain/cafe.ts';
test('exact cost and estimated contribution',()=>assert.deepEqual(quote(100000,1000000,18000,2,1000000,200000),{quantity:36000,coffee:360000,revenue:2000000,other:400000,total:760000,contribution:1240000}));
test('round half up and negative contribution',()=>{assert.equal(quote(2,1,1,1,0,0).coffee,1);assert.equal(quote(2,1,1,1,0,0).contribution,-1)});
test('reject insufficient stock, overflow and invalid quantity',()=>{assert.throws(()=>quote(10,100,11,1,0,0));assert.throws(()=>quote(10,100,1,2,Number.MAX_SAFE_INTEGER,0));assert.throws(()=>quote(10,100,1,0,0,0))});
