# pravi staze/<id>.json za sve MotoGP staze (isti oblik kao F1 podaci na sajtu)
import json,math,pickle,re,sys,time,numpy as np,networkx as nx
import ose,seme
from ose import OSM,CEN,C,loc,rs,sm,PIT,trke
from scipy.spatial import cKDTree
from scipy.ndimage import gaussian_filter1d
from shapely.geometry import Polygon,LineString,Point,box,MultiPolygon
from shapely.ops import unary_union,polygonize,linemerge
from shapely import make_valid
NAZ={'buriram':('BURIRAM','BURIRAM','TAJLAND','THAILAND',1),'lusail':('LUSAIL','LUSAIL','KATAR','QATAR',2),'goiania':('GOJANIJA','GOIÂNIA','BRAZIL','BRAZIL',3),'austin':('OSTIN','AUSTIN','SAD','USA',5),
'jerez':('JEREZ','JEREZ','ŠPANIJA','SPAIN',6),'le-mans':('LE MAN','LE MANS','FRANCUSKA','FRANCE',7),'mugello':('MUĐELO','MUGELLO','ITALIJA','ITALY',8),'barcelona':('BARSELONA','BARCELONA','ŠPANIJA','SPAIN',9),
'assen':('ASEN','ASSEN','HOLANDIJA','NETHERLANDS',10),'sachsenring':('ZAKSENRING','SACHSENRING','NEMAČKA','GERMANY',11),'brno':('BRNO','BRNO','ČEŠKA','CZECHIA',12),'silverstone':('SILVERSTONE','SILVERSTONE','VELIKA BRITANIJA','GREAT BRITAIN',13),
'spielberg':('ŠPILBERG','SPIELBERG','AUSTRIJA','AUSTRIA',14),'misano':('MIZANO','MISANO','ITALIJA','ITALY',15),'aragon':('ARAGON','ARAGÓN','ŠPANIJA','SPAIN',16),'portimao':('PORTIMÃO','PORTIMÃO','PORTUGALIJA','PORTUGAL',17),
'motegi':('MOTEGI','MOTEGI','JAPAN','JAPAN',18),'sepang':('SEPANG','SEPANG','MALEZIJA','MALAYSIA',19),'mandalika':('MANDALIKA','MANDALIKA','INDONEZIJA','INDONESIA',20),'valensija':('VALENSIJA','VALENCIA','ŠPANIJA','SPAIN',22)}
KM={'buriram':(4.554,26),'lusail':(5.380,22),'goiania':(3.835,31),'austin':(5.513,20),'jerez':(4.423,25),'le-mans':(4.185,27),'mugello':(5.245,23),'barcelona':(4.657,24),'assen':(4.542,26),'sachsenring':(3.671,30),'brno':(5.403,21),'silverstone':(5.900,20),'spielberg':(4.348,28),'misano':(4.226,27),'aragon':(5.077,23),'portimao':(4.592,25),'motegi':(4.801,24),'sepang':(5.543,20),'mandalika':(4.301,27),'valensija':(4.005,27)}
IST={'buriram':(2018,7),'lusail':(2004,24),'goiania':(1987,4),'austin':(2013,13),'jerez':(1987,41),'le-mans':(1969,39),'mugello':(1976,40),'barcelona':(1992,36),'assen':(1949,77),'sachsenring':(1961,40),'brno':(1965,53),'silverstone':(1977,25),'spielberg':(1996,15),'misano':(1980,33),'aragon':(2010,17),'portimao':(2020,8),'motegi':(1999,26),'sepang':(1999,26),'mandalika':(2022,5),'valensija':(1999,28)}
MM,AM,FB,JM,MB,EB,RF,PA='Marc Márquez','Álex Márquez','Francesco Bagnaia','Jorge Martín','Marco Bezzecchi','Enea Bastianini','Raúl Fernández','Pedro Acosta'
W={'buriram':[(2026,MB),(2025,MM),(2024,FB),(2023,JM)],'lusail':[(2026,MB),(2025,MM),(2024,FB),(2023,'Fabio Di Giannantonio')],'goiania':[(2026,MB),(1989,'Kevin Schwantz'),(1988,'Eddie Lawson'),(1987,'Wayne Gardner')],'austin':[(2026,MB),(2025,FB),(2024,'Maverick Viñales'),(2023,'Álex Rins')],
'jerez':[(2026,AM),(2025,AM),(2024,FB),(2023,FB)],'le-mans':[(2026,JM),(2025,'Johann Zarco'),(2024,JM),(2023,MB)],'mugello':[(2026,MB),(2025,MM),(2024,FB),(2023,FB)],'barcelona':[(2026,'Fabio Di Giannantonio'),(2025,AM),(2024,FB),(2023,'Aleix Espargaró')],
'assen':[(2026,'Ai Ogura'),(2025,MM),(2024,FB),(2023,FB)],'sachsenring':[(2026,MM),(2025,MM),(2024,JM),(2023,JM)],'brno':[(2026,MM),(2025,MM),(2020,'Brad Binder'),(2019,MM)],'silverstone':[(2026,RF),(2025,MB),(2024,EB),(2023,'Aleix Espargaró')],
'spielberg':[(2026,PA),(2025,MM),(2024,FB),(2023,FB)],'misano':[(2026,MM),(2025,MM),(2024,MM),(2023,JM)],'aragon':[(2026,MM),(2025,MM),(2024,MM),(2022,EB)],'portimao':[(2026,MB),(2025,MB),(2024,JM),(2023,FB)],
'motegi':[(2026,MM),(2025,FB),(2024,FB),(2023,JM)],'sepang':[(2026,MM),(2025,AM),(2024,FB),(2023,EB)],'mandalika':[(2026,MB),(2025,'Fermín Aldeguer'),(2024,JM),(2023,FB)],'valensija':[(2026,RF),(2025,MB),(2023,FB),(2022,'Álex Rins')]}
bz,mb,fb,mm,am,jm='M. Bezzecchi','M. Bezzecchi','F. Bagnaia','M. Márquez','Á. Márquez','J. Martín'
REK={'buriram':(('1:30.487',mb,2026),('1:28.652',mb,2026)),'goiania':(('1:18.654',mb,2026),('1:17.410','F. Di Giannantonio',2026)),'austin':(('2:02.037','A. Ogura',2026),('2:00.136','F. Di Giannantonio',2026)),'le-mans':(('1:31.107','E. Bastianini',2024),('1:29.324','F. Quartararo',2025)),
'barcelona':(('1:39.664','P. Acosta',2024),('1:37.536',am,2025)),'mugello':(('1:45.470',fb,2026),('1:43.921',mb,2026)),'brno':(('1:53.122','F. Di Giannantonio',2026),('1:51.139','A. Ogura',2026)),'assen':(('1:31.866',fb,2024),('1:30.540',fb,2024)),
'sachsenring':(('1:20.667',jm,2024),('1:19.041',mm,2026)),'silverstone':(('1:58.457','R. Fernández',2026),('1:56.160',jm,2026)),'aragon':(('1:46.705',mm,2025),('1:44.962',mb,2026)),'misano':(('1:30.877',fb,2024),('1:29.982',mb,2026)),'spielberg':(('1:29.519',fb,2024),('1:27.748',jm,2024)),
'motegi':(('1:43.041','E. Bastianini',2026),('1:42.371',jm,2026)),'mandalika':(('1:29.960',mb,2026),('1:28.832',mb,2025)),'sepang':(('1:58.873',am,2025),('1:56.337',fb,2024)),'lusail':(('1:52.558',mm,2026),('1:50.028',mb,2026)),'portimao':(('1:38.237','P. Acosta',2025),('1:37.201',mb,2026)),
'valensija':(('1:29.458','R. Fernández',2026),('1:27.844',mb,2026)),'jerez':(('1:37.081',am,2026),('1:35.610','F. Quartararo',2025))}
F1K={'silverstone','lusail','austin','portimao'}
def rot(d):a=math.radians(d);return np.array([[math.cos(a),-math.sin(a)],[math.sin(a),math.cos(a)]])
def krivine_f1(k,A):
    D=json.load(open('/home/claude/repo/wordpress/plugins/bumbaru-3d/assets/staze/'+k+'.json'));q=np.array([float(x) for x in re.findall(r'-?\d+\.?\d*',D['full'])]).reshape(-1,2);a=rs(q,1)[0];n=400;L=len(A);u=np.linspace(0,len(a),n,endpoint=False).astype(int);v=np.linspace(0,L,n,endpoint=False).astype(int);z=(a[u]-a.mean(0))@[1,1j];best=None
    for sh in range(n):
        y=(np.roll(A[v],-sh,0)-A.mean(0))@[1,1j];c=(np.conj(z)@y)/(np.conj(z)@z);e=np.abs(y-c*z).mean()
        if best is None or e<best[0]:best=(e,c)
    # broj stoji sa strane krivine: najbliza tacka na F1 osi, pa preslikavanje
    out=[]
    for t in D['turns']:
        p=a[np.argmin(np.hypot(a[:,0]-t[0],a[:,1]-t[1]))];m=((p-a.mean(0))@[1,1j])*best[1];out.append(int(np.argmin(np.hypot(*(A-(np.array([m.real,m.imag])+A.mean(0))).T))))
    return out
def pitlejn(k,A,FL):
    """A je zarotirana da pocinje na cilju; vraca putanju pita u metrima ili None"""
    L=len(A);t=cKDTree(A);tn=np.roll(A,-3,0)-np.roll(A,3,0);tn/=np.hypot(*tn.T)[:,None];G=nx.Graph()
    zab=re.compile(r'long lap|escape|bypass|shortcut|dragstrip|แดรก|karting|short|FE$|junior|veldkamp',re.I)
    for n,p,i in trke(k):
        if zab.search(n):continue
        q,_=rs(p,8,False);w=1 if PIT.search(n) else 2.5
        ks=[tuple(np.round(x,0)) for x in q];ks[0]=tuple(np.round(p[0],0));ks[-1]=tuple(np.round(p[-1],0))
        for a,b in zip(ks,ks[1:]):
            if a==b:continue
            d=max(t.query(np.array([a,b]))[0]);l=math.dist(a,b);G.add_edge(a,b,weight=l*(w if d>4.5 else 25),d=l)
    N=np.array(list(G.nodes));dist,ii=t.query(N);v=N-A[0];s=v@tn[0];n0=np.array([-tn[0][1],tn[0][0]]);o=v@n0
    kand=[j for j in np.where((np.abs(s)<160)&(np.abs(o)>6.5)&(np.abs(o)<75))[0]]
    best=None;ids=list(G.nodes);na=[ids[j] for j in np.where(dist<4.5)[0]];idx={ids[j]:ii[j] for j in range(len(ids))}
    for j in sorted(kand,key=lambda j:abs(s[j]))[:12]:
        try:dd,pp=nx.single_source_dijkstra(G,ids[j],weight='weight',cutoff=2500)
        except Exception:continue
        ul=[(dd[x],x) for x in na if x in dd and (-idx[x])%L<L*.33];iz=[(dd[x],x) for x in na if x in dd and idx[x]<L*.33]
        # smer: ulaz mora da ide unazad od kandidata, izlaz unapred
        jo=s[j]
        def ok(put,znak):
            q=np.array(put,float);return len(q)>2 and znak*((q[min(3,len(q)-1)]-q[0])@tn[0])>0
        ul=[(d,x) for d,x in sorted(ul)[:60] if ok(pp[x],-1)];iz=[(d,x) for d,x in sorted(iz)[:60] if ok(pp[x],1)]
        if not ul or not iz:continue
        c=ul[0][0]+iz[0][0]
        if best is None or c<best[0]:best=(c,pp[ul[0][1]][::-1]+pp[iz[0][1]][1:],idx[ul[0][1]],idx[iz[0][1]])
    if best is None:return None
    p=np.array(best[1],float);return sm(rs(p,3,False)[0],2.5,False),(best[2]-L)*2,best[3]*2
KAT={'building':'b'}
def klasa(t):
    if t.get('tunnel') in('yes','culvert') and ('highway' in t or 'waterway' in t or 'railway' in t):return None
    if t.get('building') and t['building']!='no':return 'b'
    h=t.get('highway')
    if h and not t.get('area'):
        if h.split('_link')[0] in('motorway','trunk','primary'):return 'M'
        if h.split('_link')[0] in('secondary','tertiary'):return 'R'
        if h in('residential','unclassified','living_street','service','road'):return None if t.get('service') in('parking_aisle','drive-through') else 'S'
        return None
    if t.get('amenity')=='parking':return 'p'
    n,l,u,g=t.get('natural'),t.get('leisure'),t.get('landuse'),t.get('golf')
    if n=='water' or u in('basin','reservoir') or l=='swimming_pool' or t.get('waterway')=='riverbank':return 'w'
    if t.get('waterway') in('river','stream','canal'):return 'W'
    if t.get('waterway') in('drain','ditch'):return None
    if t.get('aeroway') in('helipad','apron','hangar','taxiway','runway'):return 'A'
    if u=='forest' or n in('wood','scrub','heath','shrubbery') or u in('orchard','vineyard'):return 'f'
    if u in('residential','commercial','industrial','retail','farmyard','construction','brownfield','railway','military','education'):return 'Z'
    if u in('grass','meadow','farmland','village_green','allotments','cemetery','greenery','flowerbed','plant_nursery') or n in('grassland','wetland') or l in('park','garden','golf_course','pitch','playground') :return 'g'
    return None
OKV=box(-3,-3,213,300)
def dp(gs):
    s=''
    for p in gs:
        for g in getattr(p,'geoms',[p]):
            if g.geom_type!='Polygon' or g.area<.12:continue
            for r in [g.exterior,*g.interiors]:
                if Polygon(r).area>.05:s+='M'+'L'.join('%.1f %.1f'%t for t in list(r.coords)[:-1])+'Z'
    return s
def dl(ls):
    s=''
    for l in ls:
        for g in getattr(l,'geoms',[l]):
            if g.geom_type=='LineString' and g.length>.6:s+='M'+'L'.join('%.1f %.1f'%t for t in g.coords)
    return s
def mapa(k,T,ukl,sko):
    E=OSM[k];wy={e[1]:np.array(e[3],float).reshape(-1,2)/1e6 for e in E if e[0]=='w'};K={c:[] for c in 'gfZApwbWSMR'};obala=[]
    pol=lambda ll:Polygon(T(loc(k,ll)))
    for e in E:
        t=e[2]
        if e[0]=='w':
            ll=wy[e[1]]
            if len(ll)<2:continue
            if t.get('natural')=='coastline':obala.append(LineString(T(loc(k,ll))));continue
            if t.get('highway')=='raceway':
                q=T(loc(k,ll));l=LineString(q)
                if not l.intersects(OKV):continue
                l=l.intersection(OKV).difference(ukl);kart='kart' in t.get('sport','') or 'motocross' in t.get('sport','')
                for g in getattr(l,'geoms',[l]):
                    if g.geom_type=='LineString' and g.length>(4 if not kart else 1):K['R' if kart else 'M'].append(g.simplify(.05))
                continue
            c=klasa(t)
            if not c:continue
            if c in 'WSMR':
                l=LineString(T(loc(k,ll))).intersection(OKV)
                if not l.is_empty:K[c].append(l.simplify(.05))
            elif len(ll)>3 and np.hypot(*(ll[0]-ll[-1]))<1e-6:
                p=pol(ll)
                if p.intersects(OKV):K[c].append(p)
        elif e[0]=='r' and t.get('type')=='multipolygon':
            c=klasa(t)
            if not c or c in 'WSMR':continue
            ou=[LineString(T(loc(k,wy[int(m[0][1:])]))) for m in e[3] if m[0][0]=='w' and m[1]!='inner' and int(m[0][1:]) in wy and len(wy[int(m[0][1:])])>1]
            inn=[LineString(T(loc(k,wy[int(m[0][1:])]))) for m in e[3] if m[0][0]=='w' and m[1]=='inner' and int(m[0][1:]) in wy and len(wy[int(m[0][1:])])>1]
            P=unary_union(list(polygonize(unary_union(ou)))) if ou else None
            if P is None or P.is_empty:continue
            if inn:P=P.difference(unary_union(list(polygonize(unary_union(inn)))))
            K[c].append(P)
    if obala:
        m=linemerge(obala) if len(obala)>1 else obala[0];ls=[g for g in getattr(m,'geoms',[m])];B=box(-300,-300,510,600)
        kr=unary_union(ls+[B.exterior]);
        for p in polygonize(kr):
            q=p.representative_point();best=min(ls,key=lambda l:l.distance(q));s0=best.project(q);a=np.array(best.interpolate(max(s0-.3,0)).coords[0]);b=np.array(best.interpolate(min(s0+.3,best.length)).coords[0]);z=(b-a)[0]*(q.y-a[1])-(b-a)[1]*(q.x-a[0])
            if z>0:K['w'].append(p) # more je desno od linije (y nadole)
    M={}
    for c in 'gfZApwb':
        if not K[c]:continue
        U=unary_union([make_valid(p) for p in K[c]]).intersection(OKV);U=U.simplify(.05 if c=='b' else .08);M[c]=dp([U])
    for c in 'WSMR':
        if K[c]:M[c]=dl(K[c])
    return {a:b for a,b in M.items() if b}
def gradi(k,A,FL,kr,gr,ozn=None,T0=None,pit_m=None):
    L=len(A);A=np.roll(A,-FL,0)
    sc=lambda d:max(np.ptp(A@rot(d).T,axis=0)/[172,196])
    if T0 is None:
        ug=min(np.arange(-90,90.1,1),key=lambda d:sc(d)*(1 if abs(d)>2 else .965));ug=0 if abs(ug)<=2 else ug;m=sc(ug);R=rot(ug);B=A@R.T;c=(B.max(0)+B.min(0))/2;T=lambda p:((np.asarray(p,float)@R.T)-c)/m+[105,143.]
    else:T,m,ug=T0
    F,_=rs(T(A),1);n=len(F);z=n/L;i_=lambda i:int(round((i)*z))%n
    kr=[i_(i) for i in kr];gr=[i_(i) for i in gr];sl=LineString(np.vstack([F,F[:1]]))
    # vrh krivine: najveca zakrivljenost u okolini
    # pit
    pit=None;info=''
    pr=pitlejn(k,A,FL) if pit_m is None else pit_m
    if pr:
        P0,u0,u1=pr;P,_=rs(T(P0),.5,False);nn=len(P);t=np.arange(nn)*.5;ra=np.clip(np.minimum(t,t[-1]-t)/12,0,1);ra=ra*ra*(3-2*ra);cilj=6.8*ra
        a0=int(np.floor(u0/2*z))-25;a1=int(np.ceil(u1/2*z))+25;S=F[np.arange(a0,a1+1)%n];tS=np.gradient(S,axis=0);tS/=np.hypot(*tS.T)[:,None];nS=np.c_[-tS[:,1],tS[:,0]];ks=cKDTree(S)
        ost=F[np.arange(a1+12,a0+n-12)%n];ko=cKDTree(ost) if len(ost)>10 else None
        d,ii=ks.query(P);o=np.einsum('ij,ij->i',P-S[ii],nS[ii]);str_=1 if np.median(o[nn//4:3*nn//4])>0 else -1;Pz=P.copy()
        for it in range(2500):
            d,ii=ks.query(P);o=np.einsum('ij,ij->i',P-S[ii],nS[ii])*str_;pm=np.where(o<cilj,(cilj-o)*.2,0)[:,None]*nS[ii]*str_
            if ko is not None:
                e,jj=ko.query(P);v=P-ost[jj];v/=np.maximum(e,1e-6)[:,None];pm+=np.where((e<4.6)&(ra>.9),(4.6-e)*.22,0)[:,None]*v
            P[1:-1]+=pm[1:-1];P[1:-1]+=.35*((P[2:]+P[:-2])/2-P[1:-1])+.003*(Pz[1:-1]-P[1:-1])
        P=np.c_[gaussian_filter1d(P[:,0],6,mode='nearest'),gaussian_filter1d(P[:,1],6,mode='nearest')];P,_=rs(P,1,False);pit=LineString(P)
        dd=ks.query(P)[0];info='pit %d..%d m, %.0f mm, med %.1f, ost %.1f, prost %s'%(u0,u1,pit.length,np.median(dd),ko.query(P[len(P)//5:-len(P)//5])[0].min() if ko is not None else 9,pit.is_simple)
    g=[0]+gr+[n];put=lambda p,z=False:'M'+'L'.join('%.1f %.1f'%tuple(q) for q in p)+('Z' if z else '');FF=np.vstack([F,F[:1]])
    sec=[put(FF[g[i]:g[i+1]+1]) for i in range(4)];sek=lambda i:next(j for j in range(4) if g[j]<=i<g[j+1])+1
    ozn=ozn or [str(i+1) for i in range(len(kr))]
    dalje=[[LineString(F[np.arange(i+26,i+n-26)%n])] for i in kr]
    for gran in((4.2,38,205.8,250.5),(4,36,206,252)):
        zauz=[] if pit is None else [pit.buffer(1.2)];OK=box(*gran);turns=[None]*len(kr);fale=[]
        krz=[]
        for i in kr:
            w=6;a=F[(i-w)%n];b=F[(i+w)%n];s=F[i]-(a+b)/2;krz.append(np.hypot(*s))
        for j in sorted(range(len(kr)),key=lambda j:-krz[j]):
            i=kr[j];a=F[(i-6)%n];b=F[(i+6)%n];s=F[i]-(a+b)/2
            if np.hypot(*s)<.05:tt=b-a;s=np.array([-tt[1],tt[0]])
            s/=np.hypot(*s);best=None
            for un in range(0,181,6):
                for zz in((1,-1) if un not in(0,180) else (1,)):
                    q=rot(zz*un)@s
                    for d in(8,9,10,11,12,13,14,15,16,17,18,20,22):
                        w=F[i]+q*d;K=Point(w).buffer(4.5)
                        if not OK.contains(K) or sl.distance(Point(w))<7.75 or any(K.buffer(.6).intersects(x) for x in zauz):continue
                        # najbliza tacka staze treba da bude bas ova krivina
                        ni=int(np.argmin(np.hypot(*(F-w).T)));raz=min((ni-i)%n,(i-ni)%n);cst=un/20+(d-8)*.9+min(raz,40)*.22+(60 if any(LineString([F[i]+q*1.5,w]).crosses(x) for x in dalje[j]) else 0)
                        if best is None or cst<best[0]:best=(cst,w,K)
            if best is None:fale.append(ozn[j]);continue
            turns[j]=[round(float(best[1][0]),1),round(float(best[1][1]),1),ozn[j],sek(i)];zauz.append(best[2])
        if not fale:break
    zs=[sl.buffer(2.5)]+zauz
    def ploca(cs,w,h,raz,svoj=None):
        best=None
        for x in np.arange(3.5+w/2,206.6-w/2,1):
            for y in np.arange(38+h/2,252-h/2,1):
                D=min(math.hypot(x-c[0],y-c[1])+e for c,e in cs)
                if pit is not None and w==19 and not (best and D>=best[0]):
                    pt=pit.interpolate(pit.project(Point(x,y)));D+=(70 if k=='sachsenring' else 18) if LineString([(x,y),pt]).crosses(sl) else 0
                if best and D>=best[0]:continue
                K=box(x-w/2,y-h/2,x+w/2,y+h/2)
                if any(K.buffer(raz).intersects(q) for q in zs):continue
                if svoj and not svoj[0].distance(K)<svoj[1].distance(K)-1.5:continue
                best=(D,x,y,K)
        if best is None:return None
        zs.append(best[3]);return [round(float(best[1]),1),round(float(best[2]),1)]
    tags=[]
    if pit is not None:
        for q,tt,s in((P[min(8,len(P)//5)],'IN',4),(P[-1-min(8,len(P)//5)],'OUT',1)):
            r=ploca([(q,0)],19,7,.7)
            if r:tags.append(r+[tt,s])
            else:fale.append('PIT '+tt)
    labs=[]
    for i in range(4):
        w=g[i+1]-g[i];cs=[(F[(g[i]+int(w*f))%n],abs(f-.5)*30) for f in np.linspace(.15,.85,15)];mj=LineString(FF[g[i]:g[i+1]+1]);dr=unary_union([LineString(FF[g[h]:g[h+1]+1]) for h in range(4) if h!=i]);r=ploca(cs,26,8,1,(mj,dr)) or ploca(cs,26,8,1)
        if r:labs.append(r+[i+1])
        else:fale.append('S%d'%(i+1))
    ukl=sl.buffer(1.4) if pit is None else sl.buffer(1.4).union(LineString(T(P0)).buffer(1.6))
    tf=F[2]-F[-2];nz=NAZ[k];la,lo=CEN[k];km,kg=KM[k];cent=lambda v,p,q:'%.4f° %s'%(abs(v),p if v>=0 else q)
    D={'id':k,'serija':'motogp','map':mapa(k,T,ukl,m),'full':put(F,True),'sec':sec,'turns':[t for t in turns if t],'labs':labs,'sf':[round(float(F[0][0]),1),round(float(F[0][1]),1),round(math.degrees(math.atan2(tf[1],tf[0])),1)],
       'pit':None if pit is None else {'d':put(P),'tags':tags},'facts':{'title_sr':nz[0],'title_en':nz[1],'c_sr':nz[2],'c_en':nz[3],'coord':cent(la,'N','S')+', '+cent(lo,'E','W'),'len':km,'turns':len(kr),'laps':kg,'dist':round(km*kg,3),'first':str(IST[k][0]),'n':IST[k][1],
       'win':[[str(a),b] for a,b in W[k]],'lap':[*map(str,REK[k][0])],'q':[*map(str,REK[k][1])]}}
    json.dump(D,open('staze/'+k+'.json','w'),ensure_ascii=False,separators=(',',':'))
    # najmanji razmak izmedju dva dela staze
    tr=cKDTree(F);mi=9e9
    for i in range(0,n,2):
        for j in tr.query_ball_point(F[i],7):
            if 14<(j-i)%n<n-14:mi=min(mi,math.dist(F[i],F[j]))
    print('%-12s ug %4d, 1 mm = %.2f m, %s | fali: %s | deo-deo %s | %d KB'%(k,ug,m,info or 'BEZ PITA',fale or '-','%.1f mm'%mi if mi<9e9 else '>7',len(json.dumps(D))//1024),flush=True)
    return D
if __name__=='__main__':
    R=pickle.load(open('ose.pkl','rb'));Q=pickle.load(open('seme.pkl','rb'))
    for k in (sys.argv[1:] or [x for x in NAZ if x!='jerez']):
        A=R[k];L=len(A);FL=Q[k]['FL'];kr=list(Q[k]['kr'])
        if k in F1K:kr=[(i-FL)%L for i in krivine_f1(k,A)];assert kr==sorted(kr),(k,kr)
        ozn=['1','2a','2b']+[str(i) for i in range(3,11)] if k=='spielberg' else None
        D=gradi(k,A,FL,kr,Q[k]['gr'],ozn)
        if k=='spielberg':D['facts']['turns']=11;json.dump(D,open('staze/'+k+'.json','w'),ensure_ascii=False,separators=(',',':'))
