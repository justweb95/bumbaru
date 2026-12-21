const fs=require('fs');let src=fs.readFileSync('/home/claude/alat/ucitaj.js','utf8').replace("'staze-3mf.js'])vm","])vm");fs.writeFileSync('/home/claude/motogp/_u.js',src.replace("const b=fs","vm.runInContext(fs.readFileSync('/home/claude/motogp/js/staze-3mf.js','utf8'),cx);const b=fs"));
const{G,S,font}=require('./_u.js')('/home/claude/repo/wordpress/plugins/bumbaru-3d');
const w=(f,b)=>fs.writeFileSync('out3/'+f+'.3mf',Buffer.from(b));
for(const j of['sr','en']){const m=S.napravi(JSON.parse(fs.readFileSync('jerez.json')),{jezik:j,font});
 for(const f of m.fajlovi){const oz=/oznake/.test(f.ime);if(j==='sr'||oz)w('jerez-'+f.ime+(oz?'-'+j:''),f.bajtovi);}}
// proba zazora: osnova sa tri žleba (0,15 / 0,25 / 0,35 mm po strani, rupice 1-2-3) i jedna traka 2,6 mm
const rect=(x0,y0,x1,y1)=>G.fill([{pts:[[x0,y0],[x1,y0],[x1,y1],[x0,y1]],closed:true}]);
const obl=p=>G.exPolys(p);const d=(n,p,z0,z1)=>({naziv:n,boja:'bela',bojaNaziv:'Bela',hex:'#F3EEE5',oblik:obl(p),mesh:G.extrude(obl(p),z0,z1)});
let os=rect(0,0,24,40),zl=null;[.15,.25,.35].forEach((z,i)=>{const c=4+8*i;let r=rect(c-1.3-z,6,c+1.3+z,40);for(let k=0;k<=i;k++){r=G.union(r.concat(G.circle(c-1.8*i/2+1.8*k,3,.6)));}zl=zl?G.union(zl.concat(r)):r;});
w('proba-zleba',G.to3MF([{naziv:'Proba – osnova',x:20,y:20,delovi:[d('dole',os,0,2),d('gore',G.diff(os,zl),2,3)]},{naziv:'Proba – traka',x:50,y:20,delovi:[d('traka',rect(0,0,2.6,33),0,2.5)]}],{naslov:'Proba žleba'}));
console.log(fs.readdirSync('out3').join('\n'));
