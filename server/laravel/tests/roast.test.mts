import test from 'node:test';
import assert from 'node:assert/strict';
import {parseSamples,number,analyze,rateOfRise,turningPoint,interpolateBT,compareProfiles} from '../resources/js/domain/roast.ts';
const samples=parseSamples('seconds,bt,et\n0,100,150\n15,105,155\n30,110,160\n45,115,\n60,120,170');
test('Persian numerals and decimal separator',()=>assert.equal(number('۱۸٫۵'),18.5));
test('strict CSV and timestamps',()=>{for(const t of ['0,1,2','1,1,2\n2,2,3','0,1,2\n0,2,3','0,1,2\n1,NaN,3','0,1,2\n1,800,3'])assert.throws(()=>parseSamples(t));assert.equal(samples[3].et,null)});
test('trailing RoR with interpolated boundary',()=>{assert.deepEqual(rateOfRise(samples,30),[null,null,20,20,20]);assert.ok(Math.abs(rateOfRise(samples,20)[2]!-20)<1e-10)});
test('loss and development ratio',()=>{const r=analyze(samples,{yellow:15,firstCrack:45,drop:60},1000,840);assert.equal(r.lossPercent,16);assert.equal(r.dtr,25);assert.equal(r.developmentSeconds,15);assert.equal(r.maillardSeconds,30)});
test('unknown milestones are not invented',()=>{const r=analyze(samples,{yellow:null,firstCrack:null,drop:60},1000,840);assert.equal(r.dtr,null);assert.equal(r.maillardSeconds,null)});
test('reject invalid milestones and weights',()=>{assert.throws(()=>analyze(samples,{yellow:45,firstCrack:15,drop:60},1000,840));assert.throws(()=>analyze(samples,{yellow:null,firstCrack:null,drop:70},1000,840));assert.throws(()=>analyze(samples,{yellow:null,firstCrack:null,drop:60},840,1000))});
test('large sampling gap does not invent a slope',()=>assert.deepEqual(rateOfRise(parseSamples('0,100,\n60,120,'),30),[null,null]));

test('observed turning point with plateau',()=>{const r=parseSamples('0,190,\n10,100,\n20,100,\n30,110,');assert.equal(turningPoint(r)?.seconds,10);assert.equal(turningPoint(samples),null)});
test('comparison interpolation never extrapolates or bridges gaps',()=>{assert.equal(interpolateBT(samples,7.5),102.5);assert.equal(interpolateBT(samples,61),null);assert.equal(interpolateBT(parseSamples('0,100,\n60,120,'),30),null)});
test('comparison uses common elapsed time and reports coverage',()=>{const b=samples.map(r=>({...r,bt:r.bt+2}));const d=compareProfiles(samples,b);assert.equal(d.count,13);assert.equal(d.coverage,1);assert.equal(d.rmse,2);assert.equal(d.meanDelta,-2);const sparse=compareProfiles(samples,parseSamples('0,100,\n60,120,'));assert.equal(sparse.count,2);assert.equal(sparse.total,13)});
