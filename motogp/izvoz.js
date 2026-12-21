const fs=require('fs');let src=fs.readFileSync('/home/claude/alat/ucitaj.js','utf8').replace("'staze-3mf.js'])vm","])vm");fs.writeFileSync('/home/claude/motogp/_u.js',src.replace("const b=fs","vm.runInContext(fs.readFileSync('/home/claude/motogp/js/staze-3mf.js','utf8'),cx);const b=fs"));
const{S,font}=require('./_u.js')('/home/claude/repo/wordpress/plugins/bumbaru-3d');console.log(JSON.stringify(S.mere));
for(const j of['sr','en']){
 let m=S.napravi(JSON.parse(fs.readFileSync('jerez.json')),{jezik:j,font});fs.writeFileSync('out2/jerez-4-sektora-ploca-1-'+j+'.3mf',Buffer.from(m.bajtovi));fs.writeFileSync('out2/jerez-4-sektora-ploca-2-zelena-'+j+'.3mf',Buffer.from(m.bajtovi2));
 m=S.napravi(JSON.parse(fs.readFileSync('jerez-3s.json')),{jezik:j,font});fs.writeFileSync('out2/jerez-3-zone-'+j+'.3mf',Buffer.from(m.bajtovi));console.log(j,m.delova)}
