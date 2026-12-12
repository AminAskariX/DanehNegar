export const axes=['aroma','acidity','sweetness','bitterness','body','aftertaste'] as const;
export type Axis=typeof axes[number];
export type Intensity=Record<Axis,number>;
export function radarPoints(values:Intensity,radius=100,cx=145,cy=145):string{
 if(!Number.isFinite(radius)||radius<=0||!Number.isFinite(cx)||!Number.isFinite(cy))throw Error('Invalid geometry');
 return axes.map((axis,i)=>{const v=values[axis];if(!Number.isInteger(v)||v<0||v>5)throw Error('Invalid intensity');const a=-Math.PI/2+i*Math.PI*2/axes.length;return (cx+Math.cos(a)*radius*v/5).toFixed(2)+','+(cy+Math.sin(a)*radius*v/5).toFixed(2)}).join(' ');
}
export function differences(a:Intensity,b:Intensity){return axes.map(axis=>{const x=a[axis],y=b[axis];if(!Number.isInteger(x)||!Number.isInteger(y)||x<0||x>5||y<0||y>5)throw Error('Invalid intensity');return {axis,delta:x-y}})}
