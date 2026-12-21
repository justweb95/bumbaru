import sys;sys.path.insert(0,'/home/claude/alat')
import re,zipfile,glob,itertools
from collections import Counter
from shapely.geometry import Polygon,LineString
from shapely.ops import unary_union
exec(open('/home/claude/alat/uporedi.py').read().split("E={0")[0])
for f in sorted(glob.glob('/home/claude/motogp/out/*.3mf')):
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
    prek=[(a,b) for a,b in itertools.combinations(P,2) if P[a].intersection(P[b]).area>.05]
    razmak=min(P[a].distance(P[b]) for a,b in itertools.combinations(P,2) if 'bela' in a and not('Staza' in a and 'Pit' in b) )
    B=unary_union(list(P.values())).bounds
    print(f.split('/')[-1],len(o),'mreza, zatvorene:',ok,'preklapanja:',prek,'najmanji razmak %.2f'%razmak,'gabarit',[round(B[2]-B[0],1),round(B[3]-B[1],1)],'komada osnove',getattr(P['Staza – bela osnova'],'geoms',[1]).__len__());print(dict(Z))
