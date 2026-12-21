// učitava generator iz plugina kao u pregledaču
const fs=require('fs'),vm=require('vm');
module.exports=function(plugin){const P=plugin+'/assets/';const cx={console,setTimeout,TextEncoder,TextDecoder,Blob,URL};cx.self=cx;cx.navigator={userAgent:'chrome',appName:''};cx.window=cx;cx.globalThis=cx;vm.createContext(cx);
for(const f of['gen/vendor/clipper.js','gen/vendor/earcut.min.js','gen/vendor/opentype.min.js','gen/bumbaru-gen.js','staze-3mf.js'])vm.runInContext(fs.readFileSync(P+f,'utf8'),cx,{filename:f});
const b=fs.readFileSync(P+'gen/Montserrat-ExtraBold.ttf');cx.__b=new Uint8Array(b);
const font=vm.runInContext('opentype.parse(__b.buffer.slice?new Uint8Array(__b).buffer:__b)',cx);return{G:cx.BumbaruGen,S:cx.BumbaruStaze3MF,font,P};};
