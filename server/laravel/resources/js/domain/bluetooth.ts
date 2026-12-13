import {MAX_WEIGHT_MG,MAX_DURATION_MS,type ScaleSample} from './devices.ts';
// Project-defined experimental protocol; not a claim of compatibility with commercial scales.
export const DN_SCALE_SERVICE='8e8f2100-6741-4a52-bdd7-6c8c42e53271';
export const DN_SCALE_WEIGHT='8e8f2101-6741-4a52-bdd7-6c8c42e53271';
export function decodeDnWeight(value:DataView):number{
  if(value.byteLength!==4)throw Error('طول بسته وزن نامعتبر است.');
  const mg=value.getInt32(0,true);
  if(Math.abs(mg)>MAX_WEIGHT_MG)throw Error('وزن خارج از محدوده است.');
  return mg;
}
// Minimal structural types for the browser API, also usable by mock transports.
export interface WeightCharacteristic extends EventTarget{
  value?:DataView;startNotifications():Promise<WeightCharacteristic>;
}
export interface ScaleGatt{
  connected:boolean;connect():Promise<ScaleGatt>;disconnect():void;
  getPrimaryService(uuid:string):Promise<{getCharacteristic(uuid:string):Promise<WeightCharacteristic>}>;
}
export interface ScaleDevice extends EventTarget{ name?:string;gatt?:ScaleGatt; }
export interface BluetoothPort{requestDevice(options:{filters:{services:string[]}[]}):Promise<ScaleDevice>;}
export function browserBluetooth():BluetoothPort|null{
  if(typeof navigator==='undefined'||!globalThis.isSecureContext)return null;
  return (navigator as Navigator&{bluetooth?:BluetoothPort}).bluetooth??null;
}
export class BluetoothScale{
  readonly source='bluetooth' as const;
  private generation=0;private active=false;
  private device:ScaleDevice|null=null;private characteristic:WeightCharacteristic|null=null;
  private notification:EventListener|null=null;private disconnected:EventListener|null=null;
  private timer:ReturnType<typeof setTimeout>|null=null;
  private port:BluetoothPort;private clock:()=>number;
  constructor(port:BluetoothPort,clock:()=>number=()=>performance.now()){this.port=port;this.clock=clock;}
  private check(g:number){if(g!==this.generation||!this.active)throw Error('اتصال لغو شد.');}
  async start(onSample:(s:ScaleSample)=>void,onError:(e:Error)=>void,onConnected:()=>void=()=>{}):Promise<void>{
    if(this.active)throw Error('اتصال فعال است.');
    this.active=true;const g=++this.generation;
    let device:ScaleDevice|null=null;
    const fail=(e:unknown)=>{if(g===this.generation&&this.active){this.stop();onError(e instanceof Error?e:Error('خطای اتصال'));}};
    const watchdog=()=>{if(this.timer!==null)clearTimeout(this.timer);this.timer=setTimeout(()=>fail(Error('دریافت داده از ترازو متوقف شد.')),5000);};
    try{
      // requestDevice must be the first async operation in the user gesture.
      device=await this.port.requestDevice({filters:[{services:[DN_SCALE_SERVICE]}]});
      this.check(g);this.device=device;
      const server=device.gatt;if(!server)throw Error('GATT در دسترس نیست.');
      this.disconnected=()=>fail(Error('ارتباط با ترازو قطع شد؛ ثبت پایان یافت.'));
      device.addEventListener('gattserverdisconnected',this.disconnected);
      // Bound setup time after the picker closes; a late completion is discarded.
      this.timer=setTimeout(()=>fail(Error('زمان اتصال به پایان رسید.')),15000);
      await server.connect();this.check(g);
      const service=await server.getPrimaryService(DN_SCALE_SERVICE);this.check(g);
      const ch=await service.getCharacteristic(DN_SCALE_WEIGHT);this.check(g);
      this.characteristic=ch;
      let first:number|null=null,previous=-1;
      this.notification=()=>{
        if(g!==this.generation||!this.active)return;
        try{
          if(!ch.value)throw Error('بسته وزن خالی است.');
          const weightMg=decodeDnWeight(ch.value),now=this.clock();
          if(!Number.isFinite(now))throw Error('زمان نامعتبر است.');
          if(first===null)first=now;
          const elapsedMs=Math.round(now-first);
          if(elapsedMs<0||elapsedMs>MAX_DURATION_MS)throw Error('محدوده زمان ثبت تکمیل شد.');
          if(elapsedMs<=previous)return;
          previous=elapsedMs;watchdog();onSample({elapsedMs,weightMg});
        }catch(e){fail(e);}
      };
      ch.addEventListener('characteristicvaluechanged',this.notification);
      await ch.startNotifications();this.check(g);
      watchdog();onConnected();
    }catch(e){
      // A late GATT connection after cancellation must not remain connected.
      if(g!==this.generation){if(device&&device!==this.device&&device.gatt?.connected)device.gatt.disconnect();return;}
      fail(e);
    }
  }
  stop():void{
    ++this.generation;this.active=false;
    if(this.timer!==null){clearTimeout(this.timer);this.timer=null;}
    if(this.characteristic&&this.notification)this.characteristic.removeEventListener('characteristicvaluechanged',this.notification);
    if(this.device&&this.disconnected)this.device.removeEventListener('gattserverdisconnected',this.disconnected);
    const device=this.device;this.device=null;this.characteristic=null;this.notification=null;this.disconnected=null;
    if(device?.gatt?.connected)device.gatt.disconnect();
  }
}
