import {MAX_ARTISAN_BYTES} from './artisan.ts';
export interface ExportEntry { name:string; getFile():Promise<File> }
export interface ExportFolder { name:string; values():AsyncIterable<{kind:string;name:string;getFile?:()=>Promise<File>}> }
export type ExportChoice={name:string;size:number;modified:number;read:()=>Promise<File>};
const eligible=(name:string)=>/\.(json|csv)$/i.test(name)&&!name.startsWith('.')&&name.length<=255;
export function exportFolderPicker():null|(()=>Promise<ExportFolder>){
  if(typeof window==='undefined'||!globalThis.isSecureContext)return null;
  const w=window as Window&{showDirectoryPicker?:(options:{mode:'read'})=>Promise<ExportFolder>};
  return w.showDirectoryPicker?()=>w.showDirectoryPicker!({mode:'read'}):null;
}
export async function scanExportFolder(folder:ExportFolder):Promise<ExportChoice[]>{
  const result:ExportChoice[]=[];let count=0;
  for await(const entry of folder.values()){
    if(++count>500)throw Error('پوشه بیش از ۵۰۰ ورودی دارد؛ یک پوشه کوچک‌تر انتخاب کنید.');
    if(entry.kind!=='file'||!eligible(entry.name)||!entry.getFile)continue;
    const read=()=>entry.getFile!(),f=await read();
    if(f.size>0&&f.size<=MAX_ARTISAN_BYTES)result.push({name:f.name,size:f.size,modified:f.lastModified,read});
  }
  return result.sort((a,b)=>b.modified-a.modified||a.name.localeCompare(b.name));
}
export function listExportFiles(files:Iterable<File>):ExportChoice[]{
  const result:ExportChoice[]=[];let count=0;
  for(const f of files){
    if(++count>500)throw Error('بیش از ۵۰۰ فایل انتخاب شده است.');
    if(eligible(f.name)&&f.size>0&&f.size<=MAX_ARTISAN_BYTES)result.push({name:f.name,size:f.size,modified:f.lastModified,read:async()=>f});
  }
  return result.sort((a,b)=>b.modified-a.modified||a.name.localeCompare(b.name));
}
/** Reject a file that changed since the user reviewed the listing. Refresh before importing. */
export async function readExportChoice(entry:ExportChoice):Promise<File>{
  const f=await entry.read();
  if(f.name!==entry.name||f.size!==entry.size||f.lastModified!==entry.modified)throw Error('فایل تغییر کرده است؛ فهرست را تازه کنید.');
  if(f.size<=0||f.size>MAX_ARTISAN_BYTES)throw Error('حجم فایل نامعتبر است.');
  return f;
}
