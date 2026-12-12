import test from 'node:test';import assert from 'node:assert/strict';import {axes,radarPoints,differences,type Intensity} from '../resources/js/domain/sensory.ts';
const scores=(n:number)=>Object.fromEntries(axes.map(a=>[a,n])) as Intensity;
test('zero intensity collapses to center',()=>assert.equal(radarPoints(scores(0)),Array(6).fill('145.00,145.00').join(' ')));
test('five intensity reaches outer ring',()=>assert.equal(radarPoints(scores(5)).split(' ')[0],'145.00,45.00'));
test('comparison reports signed axis differences without a quality score',()=>assert.deepEqual(differences(scores(3),scores(4)),axes.map(axis=>({axis,delta:-1}))));
test('invalid scores fail',()=>{assert.throws(()=>radarPoints(scores(6)));assert.throws(()=>differences(scores(2.5),scores(1)))});
