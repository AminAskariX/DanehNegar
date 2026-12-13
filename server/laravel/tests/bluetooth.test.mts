import test from 'node:test';
import assert from 'node:assert/strict';
import {BluetoothScale,decodeDnWeight,DN_SCALE_SERVICE,DN_SCALE_WEIGHT,type ScaleGatt,type ScaleDevice,type WeightCharacteristic} from '../resources/js/domain/bluetooth.ts';
function packet(n:number){const v=new DataView(new ArrayBuffer(4));v.setInt32(0,n,true);return v;}
function fake(){
 class Ch extends EventTarget implements WeightCharacteristic{
   value?:DataView;
   async startNotifications(){return this;}
   send(n:number){this.value=packet(n);this.dispatchEvent(new Event('characteristicvaluechanged'));}
 }
 const ch=new Ch(),device=new EventTarget() as ScaleDevice;
 const gatt:ScaleGatt={connected:false,async connect(){this.connected=true;return this;},disconnect(){this.connected=false;device.dispatchEvent(new Event('gattserverdisconnected'));},async getPrimaryService(uuid){assert.equal(uuid,DN_SCALE_SERVICE);return {async getCharacteristic(id){assert.equal(id,DN_SCALE_WEIGHT);return ch;}};}};
 device.gatt=gatt;
 return {device,ch,gatt,port:{async requestDevice(options:{filters:{services:string[]}[]}){assert.deepEqual(options,{filters:[{services:[DN_SCALE_SERVICE]}]});return device;}}};
}
test('DN protocol signed little-endian milligrams, exact length and bounds',()=>{
 assert.equal(decodeDnWeight(packet(-1250)),-1250);assert.equal(decodeDnWeight(packet(12500)),12500);
 assert.throws(()=>decodeDnWeight(packet(10000001)));assert.throws(()=>decodeDnWeight(new DataView(new ArrayBuffer(5))));
});
test('notifications use relative time, duplicate milliseconds are skipped, disconnect terminates',async()=>{
 const f=fake();let now=100;const rows:unknown[]=[],errors:Error[]=[];
 const a=new BluetoothScale(f.port,()=>now);
 await a.start(s=>rows.push(s),e=>errors.push(e));
 f.ch.send(-100);f.ch.send(200);now=350;f.ch.send(1200);
 assert.deepEqual(rows,[{elapsedMs:0,weightMg:-100},{elapsedMs:250,weightMg:1200}]);
 f.gatt.disconnect();f.ch.send(3);assert.equal(rows.length,2);assert.equal(errors.length,1);
});
test('cancelled chooser cannot start recording or connect late device',async()=>{
 const f=fake();let resolve!:(d:ScaleDevice)=>void;
 const a=new BluetoothScale({requestDevice:()=>new Promise(r=>resolve=r)});
 const done=a.start(()=>assert.fail(),()=>assert.fail());a.stop();resolve(f.device);await done;
 assert.equal(f.gatt.connected,false);
});
test('malformed notification stops recording and removes listeners',async()=>{
 const f=fake(),errors:Error[]=[];const a=new BluetoothScale(f.port);
 await a.start(()=>assert.fail(),e=>errors.push(e));
 f.ch.value=new DataView(new ArrayBuffer(2));f.ch.dispatchEvent(new Event('characteristicvaluechanged'));
 assert.equal(errors.length,1);assert.equal(f.gatt.connected,false);
 f.ch.send(10);assert.equal(errors.length,1);
});
