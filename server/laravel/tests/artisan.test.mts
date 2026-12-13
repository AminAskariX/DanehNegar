import test from 'node:test';
import assert from 'node:assert/strict';
import {importArtisanJson,importArtisanCsv} from '../resources/js/domain/artisan.ts';
const fixture={mode:'C',timex:[0.1,10.1,10.3,20.1,30.1,40.1,50.1],temp1:[210,200,201,190,195,205,100],temp2:[190,180,181,140,170,205,100],timeindex:[1,3,4,0,0,0,5,0],weight:[1000,840,'g'],title:'Fixture',roastUUID:'a'.repeat(32)};
const parse=(p:object)=>importArtisanJson(JSON.stringify(p));
test('Artisan JSON trims preheat/cooling, maps ET/BT and markers',()=>{
 const a=parse(fixture);
 assert.deepEqual(a.samples,[{seconds:0,bt:180,et:200},{seconds:10,bt:140,et:190},{seconds:20,bt:170,et:195},{seconds:30,bt:205,et:205}]);
 assert.deepEqual(a.milestones,{yellow:10,firstCrack:20,drop:30});assert.equal(a.discardedCount,1);assert.equal(a.greenG,1000);assert.equal(a.roastedG,840);
});
test('Fahrenheit, missing ET, absent weight, pounds',()=>{
 const a=parse({...fixture,mode:'F',temp1:fixture.temp1.map((x,i)=>i===1?-1:x*9/5+32),temp2:fixture.temp2.map(x=>x*9/5+32),weight:[2,0,'lb'],timeindex:[1,0,4,0,0,0,5,0]});
 assert.equal(a.samples[0].bt,180);assert.equal(a.samples[0].et,null);assert.equal(a.greenG,907.185);assert.equal(a.roastedG,null);assert.equal(a.milestones.yellow,null);
});
test('reject invalid timestamps, missing BT, incomplete roast and Python literal',()=>{
 for(const bad of [{timex:[0,1]},{mode:'K'},{timeindex:[1,3,4,0,0,0,0,0]},{temp2:[0,-1,2,3,4,5,6]},{timeindex:[1,4,3,0,0,0,5,0]}])assert.throws(()=>parse({...fixture,...bad}));
 assert.throws(()=>importArtisanJson("{'mode':'C'}"));
});

test('native tab-separated Artisan CSV uses primary ET/BT and named events',()=>{
 const f='Date:01.01.2026\tUnit:F\tCHARGE:00:10\tDRYe:00:20\tFCs:00:30\tDROP:00:40\r\nTime1\tTime2\tET\tBT\tEvent\tET\r\n00:00\t\t400\t350\t\t999\r\n00:10\t00:00\t392\t356\tCHARGE\t999\r\n00:20\t00:10\t374\t284\tDRY End\t999\r\n00:30\t00:20\t392\t338\tFCs\t999\r\n00:40\t00:30\t401\t401\tDROP\t999\r\n00:50\t00:40\t100\t100\t\t999\r\n';
 const a=importArtisanCsv(f);
 assert.equal(a.samples[0].bt,180);assert.equal(a.samples[0].et,200);assert.equal(a.milestones.drop,30);assert.equal(a.greenG,null);
 assert.throws(()=>importArtisanCsv(f.replace('00:40\t00:30\t401\t401\tDROP','00:40\t00:30\t401\t401\t')));
 assert.throws(()=>importArtisanCsv(f.replace('DROP:00:40','DROP:00:41')));
});
