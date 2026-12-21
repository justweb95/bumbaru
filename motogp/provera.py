import sys;sys.path.insert(0,'/home/claude/alat')
import re,zipfile,glob,itertools
from collections import Counter
from shapely.geometry import Polygon,LineString
from shapely.ops import unary_union
exec(open('/home/claude/alat/uporedi.py').read().split("E={0")[0])
for f in sorted(glob.glob('/home/claude/motogp/out2/*.3mf')):
    x,o=ucitaj(f);ok=True;P={};boje=set();Z=Counter()
    for n,b,v,t in o:
        e=Counter()
        for q in t:
            for i in range(3):e[(q[i],q[(i+1)%3])]+=1
        c=all(e[(b_,a)]==k for (a,b_),k in e.items());ok&=c
        if not c:print('nije zatvoreno',n)
        V=[(float(p[0]),float(p[1]),float(p[2])) for p in v];z=(min(p[2] for p in V),max(p[2] for p in V));Z[(b,)+z]+=1
        if b=='0':
            zt=z[1];P[n]=unary_union([Polygon([V[int(i)][:2] for i in q]).buffer(0) for q in t if all(V[int(i)][2]==zt for i in q)]).buffer(.001)
    prek=[(a,b) for a,b in itertools.combinations([n for n in P if 'gore' not in n],2) if P[a].intersection(P[b]).area>.05]
    razmak=min(P[a].distance(P[b]) for a,b in itertools.combinations(P,2) if not('Staza' in a and ('Pit' in b or 'gore' in b)) and 'gore' not in a)
    B=unary_union(list(P.values())).bounds
    print(f.split('/')[-1],len(o),'mreza, zatvorene:',ok,'preklapanja:',prek,'najmanji razmak %.2f'%razmak,'gabarit',[round(B[2]-B[0],1),round(B[3]-B[1],1)]);print(dict(Z))

def oblik(f,n,z):
    x,o=ucitaj('/home/claude/motogp/out2/'+f)
    for a,b,v,t in o:
        if a==n:
            V=[tuple(map(float,p)) for p in v];return unary_union([Polygon([V[int(i)][:2] for i in q]).buffer(0) for q in t if all(abs(V[int(i)][2]-z)<1e-6 for i in q)]).buffer(.001)
p1='jerez-4-sektora-ploca-1-sr.3mf';b=oblik(p1,'Staza – bela osnova',0);g=oblik(p1,'Staza – bela osnova (gore, sa žlebom)',3.0);tr=oblik('jerez-4-sektora-ploca-2-zelena-sr.3mf','Traka – sektor 4',0)
zl=b.difference(g).buffer(-.02).buffer(.02);print('zleb komada',len(getattr(zl,'geoms',[1])),'traka komada',len(getattr(tr,'geoms',[1])),'traka cela u zlebu:',tr.difference(zl).area<.02,'zazor %.2f'%tr.distance(zl.boundary),'duzina trake mm %.0f'%(tr.area/2.6))
s3=oblik(p1,'Staza – sektor 3',4.5);print('razmak traka-zuta %.2f'%tr.distance(s3))
