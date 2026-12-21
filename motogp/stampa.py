import sys,json,os;sys.path.insert(0,'/home/claude/alat');from render import render
from PIL import Image
J='/home/claude/motogp/js/staze.js';I='/home/claude/motogp/isp2/MotoGP Jerez/'
a=json.load(open('jerez.json'));b=json.load(open('jerez-3s.json'));sc=2480/840;jobs=[];o={'stampa':True,'oznake':True}
A,B=I+'A - 4 sektora (zeleni odvojeno)/',I+'B - 3 zone (jedna stampa)/'
os.makedirs(A,exist_ok=True);os.makedirs(B,exist_ok=True)
for D,f,n in((a,A,'jerez-4-sektora'),(b,B,'jerez-3-zone')):
    for j in('sr','en'):
        for p in('info','pobednici'):
            q=f+n+'-podloga-%s-%s'%(p,j);jobs+=[(D,q+'.png',{'podloga':p,'jezik':j},o,sc),(D,q+'.pdf',{'podloga':p,'jezik':j},o,1)]
    jobs.append((D,f+n+'-pregled.png',{'podloga':'pobednici','jezik':'sr'},{'ram':True},1.3))
render(jobs,J)
for D,q,*_ in jobs:
    if q.endswith('.png') and 'podloga' in q:
        im=Image.open(q).convert('RGB');im=im if im.size==(2480,3508) else im.resize((2480,3508),Image.LANCZOS);im.save(q,dpi=(300,300))
