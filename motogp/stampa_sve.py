import sys,json,os,glob,shutil;sys.path.insert(0,'/home/claude/alat');from render import render
from PIL import Image
J='/home/claude/motogp/js/staze.js';O='/home/claude/motogp/isporuka/MotoGP 2027/';o={'stampa':True,'oznake':True};sc=2480/840
import sve
for k in (sys.argv[1:] or [os.path.basename(f)[:-5] for f in sorted(glob.glob('staze/*.json'))]):
    D=json.load(open('staze/'+k+'.json'));r,n=sve.NAZ[k][4],sve.NAZ[k][1].title();n={'Goiânia':'Goiania','Portimão':'Portimao','Aragón':'Aragon'}.get(n,n)
    d=O+'%02d %s/'%(r,n);a,s=d+'Podloga A4/',d+'Za stampu 3MF/';os.makedirs(a,exist_ok=True);os.makedirs(s,exist_ok=True);jobs=[]
    for j in('sr','en'):
        for p in('info','pobednici'):
            q=a+k+'-podloga-%s-%s'%(p,j);jobs+=[(D,q+'.png',{'podloga':p,'jezik':j},o,sc),(D,q+'.pdf',{'podloga':p,'jezik':j},o,1)]
    jobs.append((D,d+k+'-pregled.png',{'podloga':'pobednici','jezik':'sr'},{'ram':True},1.3));render(jobs,J)
    for _,q,*z in jobs:
        if q.endswith('.png') and 'podloga' in q.split('/')[-1]:
            im=Image.open(q).convert('RGB');im=im if im.size==(2480,3508) else im.resize((2480,3508),Image.LANCZOS);im.save(q,dpi=(300,300))
    for f in glob.glob('out4/'+k+'/*.3mf'):shutil.copy(f,s)
    print(k,len(os.listdir(a)),len(os.listdir(s)),flush=True)
