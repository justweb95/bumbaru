import re,zipfile,glob,sys
from collections import Counter
from shapely.geometry import Polygon
from shapely.ops import unary_union
import matplotlib;matplotlib.use('Agg');import matplotlib.pyplot as plt
from matplotlib.collections import PolyCollection
exec(open('/home/claude/alat/uporedi.py').read().split("E={0")[0])
D='/home/claude/motogp/out3/'
def citaj(f):
    x,o=ucitaj(D+f);hx=re.findall(r'displaycolor="(#......)',x)
    it={c:(float(a),float(b)) for m in re.finditer(r'<item objectid="(\d+)" transform="1 0 0 0 1 0 0 0 1 ([-\d.]+) ([-\d.]+) 0"',x) for a,b in [(m[2],m[3])] for c in re.findall(r'<object id="%s".*?</object>'%m[1],x,re.S)[0].split('objectid="')[1:] for c in [c.split('"')[0]]}
    ids=re.findall(r'<object id="(\d+)" type="model" name="[^"]*" pid',x);r=[]
    for i,(n,b,v,t) in zip(ids,o):
        e=Counter()
        for q in t:
            for k in range(3):e[(q[k],q[(k+1)%3])]+=1
        assert all(e[(b_,a)]==k for (a,b_),k in e.items()),(f,n)
        dx,dy=it[i];V=[(float(p[0])+dx,float(p[1])+dy,float(p[2])) for p in v];r.append((n,hx[int(b)],V,[[V[int(k)] for k in q] for q in t]))
    return r
def presek(d,z):return unary_union([Polygon([p[:2] for p in q]).buffer(0) for q in d[3] if all(abs(p[2]-z)<1e-6 for p in q)]).buffer(.001)
if __name__=='__main__':
    for f in sorted(glob.glob(D+'*.3mf')):
        r=citaj(f.split('/')[-1]);P=[p for d in r for p in d[2]];print(f.split('/')[-1],'boja:',len({d[1] for d in r}),'gabarit %.0f x %.0f x %.1f'%tuple(max(p[i] for p in P)-min(p[i] for p in P) for i in range(3)))
    o=citaj('jerez-1-osnova-bela.3mf');b=presek(o[0],0);g=presek(o[1],3);zl=b.difference(g).buffer(-.02).buffer(.02);print('zleb komada',len(getattr(zl,'geoms',[1])),'dno',o[1][2][0][2] if 0 else min(p[2] for p in o[1][2]))
    T=[presek(citaj(x)[0],0) for x in ['jerez-2-traka-sektor-1-crvena.3mf','jerez-2-traka-sektor-2-plava.3mf','jerez-2-traka-sektor-3-zuta.3mf','jerez-2-traka-sektor-4-zelena.3mf']]
    for i,t in enumerate(T):print('traka',i+1,'komada',len(getattr(t,'geoms',[1])),'u zlebu',t.difference(zl).area<.02,'zazor do zida %.2f'%t.distance(zl.boundary),'duzina %.0f mm'%(t.area/2.6),'plastika %.1f g'%(t.area*2.5*1.24/1000),'do sledece %.2f'%t.distance(T[(i+1)%4]))
    F=['jerez-1-osnova-bela.3mf','traka','jerez-3-oznake-sektori-1-2-3-sr.3mf','jerez-4-oznake-sektor-4-sr.3mf'];N=['1. Osnova (samo bela, sa žlebom)','2. Četiri trake, svaka posebno u svojoj boji','3. Brojevi i pločice, sektori 1–3','4. Brojevi i pločice, sektor 4']
    fig,ax=plt.subplots(1,4,figsize=(22,7.2),dpi=75,gridspec_kw={'width_ratios':[1,1,.8,.8]})
    for a,f,n in zip(ax,F,N):
        R=[d for x in ([y.split('/')[-1] for y in sorted(glob.glob(D+'*traka-sektor*'))] if f=='traka' else [f]) for d in citaj(x)];L=[]
        for d in R:
            for q in d[3]:
                if q[0][2]==q[1][2]==q[2][2]>0:L.append((q[0][2],[p[:2] for p in q],'#aaa597' if (f==F[0] and q[0][2]==2) else d[1]))
        L.sort(key=lambda t:t[0]);a.add_collection(PolyCollection([l[1] for l in L],facecolors=[l[2] for l in L],edgecolors=[l[2] for l in L],linewidths=.2));a.autoscale();a.margins(.06);a.set_aspect('equal');a.set_facecolor('#6f8791');a.set_xticks([]);a.set_yticks([]);a.set_title(n,fontsize=15)
    plt.tight_layout();plt.savefig('/home/claude/motogp/delovi.png')
