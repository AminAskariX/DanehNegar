import test from 'node:test';
import assert from 'node:assert/strict';
import {listExportFiles,scanExportFolder,readExportChoice,type ExportFolder} from '../resources/js/domain/artisan-folder.ts';
const f=(name:string,modified:number)=>new File(['{}'],name,{lastModified:modified});
test('sort local exports, ignore other formats and cap file count',()=>{
 const rows=listExportFiles([f('old.json',1),f('new.CSV',2),f('note.txt',3),f('.secret.json',4)]);
 assert.deepEqual(rows.map(x=>x.name),['new.CSV','old.json']);
 assert.throws(()=>listExportFiles(Array.from({length:501},()=>f('x.json',1))));
});
test('scan selected directory without recursion and reject changed file',async()=>{
 let file=f('roast.json',1);
 const folder:ExportFolder={name:'exports',async *values(){yield {kind:'directory',name:'nested'};yield {kind:'file',name:'roast.json',getFile:async()=>file};}};
 const rows=await scanExportFolder(folder);assert.equal(rows.length,1);assert.equal((await readExportChoice(rows[0])).name,'roast.json');
 file=f('roast.json',2);await assert.rejects(()=>readExportChoice(rows[0]),/فایل تغییر کرده/);
});
