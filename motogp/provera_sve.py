import sys,glob,os,json,re
import provera as pv
from provera import citaj,presek
from shapely.ops import unary_union
B=0
for d in sorted(glob.glob('/home/claude/motogp/out4/*/')):
    k=d.split('/')[-2];pv.D=d;g=[];D=json.load(open('staze/'+k+'.json'))
    for f in sorted(glob.glob(d+'*.3mf')):
        r=citaj(os.path.basename(f));P=[p for x in r for p in x[2]];e=[max(p[i] for p in P)-min(p[i] for p in P) for i in range(3)];c=len({x[1] for x in r});n=os.path.basename(f)
        lim={'osnova':1,'traka':1,'sektori-1-2-3':4,'sektor-4-':2}
        m=next(v for q,v in lim.items() if q in n)
        if c>m or max(e[:2])>250 or min(p[2] for p in P)<-1e-6:g.append((n,c,e))
        if 'osnova' in n:os_e=e
    o=citaj(k+'-1-osnova-bela.3mf');b=presek(o[0],0);t=max(p[2] for p in o[1][2]);zl=b.difference(presek(o[1],t)).buffer(-.02).buffer(.02)
    T=[presek(citaj(k+'-2-traka-sektor-'+x+'.3mf')[0],0) for x in('1-crvena','2-plava','3-zuta','4-zelena')]
    ok=all(x.difference(zl).area<.02 and x.geom_type=='Polygon' for x in T);pre=max(T[i].intersection(T[j]).area for i in range(4) for j in range(i));zz=min(x.distance(zl.boundary) for x in T);sp=[round(T[i].distance(T[(i+1)%4]),2) for i in range(4)]
    kom=len(getattr(b,'geoms',[1]));nt=len(D['turns']);labn=len(D['labs']);tg=len(D['pit']['tags']) if D['pit'] else 0
    dl=sum(x.area/2.6 for x in T)
    print('%-12s osnova %.0fx%.0fx%.1f kom %d | trake u žlebu %s, zazor %.2f, spojevi %s, preklop %.3f | staza %.0f mm | krivina %d labs %d pit %d | greske %s'%(k,*os_e,kom,ok,zz,sp,pre,dl,nt,labn,tg,g or '-'));B+=bool(g) or not ok or pre>0.001 or kom!=1
print('problema:',B)
