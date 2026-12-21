const fs=require('fs');const{S,font,P}=require('./ucitaj')('/home/claude/repo/wordpress/plugins/bumbaru-3d');const out=process.argv[2],jz=(process.argv[3]||'sr').split(',');
for(const s of JSON.parse(fs.readFileSync(P+'staze/staze.json')))for(const j of jz){
 const D=JSON.parse(fs.readFileSync(P+'staze/'+s.id+'.json'));const m=S.napravi(D,{jezik:j,font});
 fs.writeFileSync(out+'/'+s.id+'-'+j+'.3mf',Buffer.from(m.bajtovi));}
console.log(JSON.stringify(S.mere));
