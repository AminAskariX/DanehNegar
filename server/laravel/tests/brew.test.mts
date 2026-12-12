import test from 'node:test';
import assert from 'node:assert/strict';
import {brewMetrics} from '../resources/js/domain/brew.ts';
const espresso={doseG:18,waterG:null,beverageG:36,tdsPercent:10,seconds:30,temperatureC:93};
test('espresso ratio and extraction yield',()=>{const r=brewMetrics(espresso);assert.equal(r.beverageRatio,2);assert.equal(r.extractionYield,20);assert.equal(r.waterRatio,null);assert.equal(r.dissolvedSolidsG,3.6);assert.equal(r.averageFlow,1.2)});
test('filter uses distinct input and beverage weights',()=>{const r=brewMetrics({...espresso,doseG:15,waterG:250,beverageG:220,tdsPercent:1.3});assert.ok(Math.abs(r.extractionYield!-19.0666666667)<1e-9);assert.equal(r.waterRatio,250/15)});
test('missing readings remain unknown',()=>{const r=brewMetrics({...espresso,tdsPercent:null,seconds:null});assert.equal(r.extractionYield,null);assert.equal(r.dissolvedSolidsG,null);assert.equal(r.averageFlow,null)});
test('zero TDS is not treated as missing',()=>assert.equal(brewMetrics({...espresso,tdsPercent:0}).extractionYield,0));
test('invalid inputs rejected',()=>{for(const patch of [{doseG:0},{beverageG:-1},{tdsPercent:101},{tdsPercent:90},{waterG:Infinity},{seconds:0},{seconds:1.5},{temperatureC:101}])assert.throws(()=>brewMetrics({...espresso,...patch}))});
