import test from 'node:test';
import assert from 'node:assert/strict';
import {ScaleCapture,flowAt,summarize,simulatedSample,captureCsv,parseCaptureCsv,validateSample} from '../resources/js/domain/devices.ts';
test('capture validates ordered integer samples and refuses after finish',()=>{
 const c=new ScaleCapture('simulator');assert.throws(()=>c.append({elapsedMs:1,weightMg:0}));
 c.append({elapsedMs:0,weightMg:0});c.append({elapsedMs:250,weightMg:150});
 assert.throws(()=>c.append({elapsedMs:250,weightMg:200}));assert.throws(()=>c.append({elapsedMs:300,weightMg:1.1}));
 c.finish();assert.throws(()=>c.append({elapsedMs:500,weightMg:300}));assert.equal(c.samples.length,2);
});
test('flow uses interpolation and does not invent data across gaps',()=>{
 const rows=[0,500,1000,1500,2000,2500].map(elapsedMs=>({elapsedMs,weightMg:elapsedMs*2}));
 assert.equal(flowAt(rows),2);assert.equal(flowAt(rows,1750),2);
 assert.equal(flowAt([rows[0],rows[5]]),null);assert.equal(flowAt(rows.slice(0,2)),null);
 assert.equal(summarize(rows).averageFlow,2);
});
test('signed flow and negative tare values are preserved',()=>{
 const rows=[0,1000,2000].map(elapsedMs=>({elapsedMs,weightMg:1000-elapsedMs}));
 assert.equal(flowAt(rows),-1);assert.equal(summarize(rows).netMg,-2000);
});
test('simulation is reproducible and tagged in export',()=>{
 assert.equal(simulatedSample(3000).weightMg,0);assert.equal(simulatedSample(8000).weightMg,3000);
 assert.equal(simulatedSample(30000).weightMg,29400);
 assert.match(captureCsv('simulator',[simulatedSample(0),simulatedSample(8000)]),/^source,elapsed_ms,weight_mg\r\nsimulator,0,0\r\nsimulator,8000,3000\r\n$/);
 assert.throws(()=>validateSample({elapsedMs:1800001,weightMg:0}));assert.throws(()=>validateSample({elapsedMs:0,weightMg:10000001}));
});
test('empty capture is unknown, not measured zero',()=>{assert.equal(summarize([]).weightMg,null);assert.equal(summarize([]).flow,null);});

test('CSV roundtrip retains signed integer data and provenance',()=>{
 const rows=[{elapsedMs:0,weightMg:-500},{elapsedMs:250,weightMg:123}];
 assert.deepEqual(parseCaptureCsv(captureCsv('manual',rows)),{source:'manual',samples:rows});
});
test('CSV rejects mixed sources, malformed numbers, extra columns and nonmonotonic samples',()=>{
 const h='source,elapsed_ms,weight_mg\n';
 for(const bad of ['simulator,0,0\nbluetooth,1,1','manual,0,1e3','manual,0,1,2','manual,0,0\nmanual,0,2','manual,1,0','manual,0,10000001','manual,0,0\n\n']){
  assert.throws(()=>parseCaptureCsv(h+bad));
 }
});
