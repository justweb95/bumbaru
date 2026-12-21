const fs=require('fs');const{G,S,font}=require('./_u.js')('/home/claude/repo/wordpress/plugins/bumbaru-3d');
for(const f of fs.readdirSync('staze')){const k=f.replace('.json',''),d='out4/'+k+'/';fs.mkdirSync(d,{recursive:true});
 for(const j of['sr','en']){const m=S.napravi(JSON.parse(fs.readFileSync('staze/'+f)),{jezik:j,font});for(const x of m.fajlovi){const oz=/oznake/.test(x.ime);if(j==='sr'||oz)fs.writeFileSync(d+k+'-'+x.ime+(oz?'-'+j:'')+'.3mf',Buffer.from(x.bajtovi));}}
 console.log(k,fs.readdirSync(d).length);}
