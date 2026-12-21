import sys,json;sys.path.insert(0,'/home/claude/alat');from render import render
J='/home/claude/motogp/js/staze.js';I='/home/claude/motogp/isp/2 - MotoGP Jerez/'
a=json.load(open('jerez.json'));b=json.load(open('jerez-3s.json'));sc=2480/840;jobs=[];o={'stampa':True,'oznake':True}
for j in('sr','en'):
    for p in('info','pobednici'):
        n=I+'Podloga A4/jerez-podloga-%s-%s'%(p,j);jobs+=[(a,n+'.png',{'podloga':p,'jezik':j},o,sc),(a,n+'.pdf',{'podloga':p,'jezik':j},o,1)]
for p in('info','pobednici'):jobs.append((b,I+'Varijanta sa 3 sektora/jerez-3-sektora-podloga-%s-sr.png'%p,{'podloga':p,'jezik':'sr'},o,sc))
jobs+=[(a,I+'jerez-pregled-u-ramu.png',{'podloga':'pobednici','jezik':'sr'},{'ram':True},1.6),(b,I+'Varijanta sa 3 sektora/pregled-3-sektora.png',{'podloga':'pobednici','jezik':'sr'},{'ram':True},1.2)]
render(jobs,J)
from PIL import Image
import glob
for f in glob.glob(I+'**/*podloga*.png',recursive=True):
    im=Image.open(f).convert('RGB').resize((2480,3508),Image.LANCZOS) if Image.open(f).size!=(2480,3508) else Image.open(f).convert('RGB');im.save(f,dpi=(300,300));print(f.split('/')[-1],im.size)
