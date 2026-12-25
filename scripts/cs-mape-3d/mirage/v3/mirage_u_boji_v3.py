"""CS2 Mirage u boji, v3: po oznakama vlasnika – boja samo na slovima, spawnovima i 4. boji; kuće su bež, crvene cerade i palme na Top Midu izbačene.
Upotreba: [BOJA4=braon] python3 mirage_u_boji_v3.py stara.3mf izlaz.3mf [slicica.png]
BOJA4=zelena (podrazumevano): cerada na B i 3 palme kod A; BOJA4=braon: sanduci, cerada bež, bez palmi."""
import os
BRAON=os.environ.get("BOJA4")=="braon"
import sys,re,zipfile,uuid,json,numpy as np,manifold3d as m3
from collections import defaultdict
from shapely.geometry import Polygon,LineString,Point,box,MultiPoint
from shapely.geometry.polygon import orient
from shapely.ops import unary_union
from shapely import affinity
SRC,OUT=sys.argv[1],sys.argv[2]; Mf=m3.Manifold
def U(l): return Mf.batch_boolean(list(l),m3.OpType.Add)
def polys(g): return [g] if g.geom_type=='Polygon' else [p for p in getattr(g,'geoms',[]) if p.geom_type=='Polygon']
def ext(g,z0,z1):
    o=[]
    for p in polys(g):
        if p.area<.02: continue
        p=orient(p); o.append(Mf.extrude(m3.CrossSection([np.array(p.exterior.coords)[:-1]]+[np.array(i.coords)[:-1] for i in p.interiors]),z1-z0).translate((0,0,z0)))
    return U(o)
R=lambda x0,x1,y0,y1: box(x0,y0,x1,y1)
bk=lambda x0,x1,y0,y1,z0,z1: Mf.cube((x1-x0,y1-y0,z1-z0)).translate((x0,y0,z0))
cist=lambda g,r: g.buffer(-r,join_style=2).buffer(2*r,join_style=2).buffer(-r,join_style=2)   # skida zupce i pukotine uže od 2r
z=zipfile.ZipFile(SRC); model=z.read('3D/Objects/object_1.model').decode()
O={}
for i,b in re.findall(r'<object id="(\d+)"[^>]*>(.*?)</object>',model,re.S):
    v=np.array(re.findall(r'<vertex x="([^"]+)" y="([^"]+)" z="([^"]+)"',b),float); f=np.array(re.findall(r'<triangle v1="(\d+)" v2="(\d+)" v3="(\d+)"',b),int)
    if len(v): O[int(i)]=(v,f)
def mreze(i): v,f=O[i]; return Mf(m3.Mesh(vert_properties=v.astype(np.float32),tri_verts=f.astype(np.uint32)))

# ================= OSNOVA: gornje površine stare mape -> čiste prizme =================
def nivo(h):
    if 4.35<=h<=5.15: return 4.8           # glavni pod (stari žlebovi za slova i sanduke nestaju)
    if 2.4<=h<=2.75: return 2.6            # donji pod: mid, CT, T strana
    return round(h*5)/5
v,f=O[1]; T=v[f]; n=np.cross(T[:,1]-T[:,0],T[:,2]-T[:,0]); L=np.linalg.norm(n,axis=1); n=n/np.maximum(L,1e-12)[:,None]
ravno,koso=defaultdict(list),defaultdict(list)
for t,nn,a in zip(T,n,L/2):
    if nn[2]<.02 or a<1e-5: continue
    p=Polygon(t[:,:2])
    if not p.is_valid or p.area<1e-5: continue
    if nn[2]>.9995:
        ravno[nivo(t[:,2].mean())].append(p)
    else:
        k=tuple(np.round(nn,2))+(round(float(nn@t[0]),1),); koso[k].append((p,nn,float(nn@t[0]),a))
S=[];FOOT=[]
for h,l in sorted(ravno.items()):
    g=cist(unary_union([p.buffer(.01,join_style=2) for p in l]),.12)
    g=unary_union([p for p in polys(g) if p.area>.35])
    if h<.3: h=1.0                          # najdublje rupe dobiju dno 1 mm
    if g.is_empty: continue
    FOOT.append(g); S.append(ext(g.buffer(.06,join_style=2),0,h))
    if h==8.8:                               # veliki ravni krovovi (Market, Connector) dobiju atiku
        for q in polys(g.buffer(-2.3,join_style=2).buffer(2.3,join_style=2)):
            if q.area>45: S.append(ext(q.difference(q.buffer(-.9,join_style=2)),h-.2,h+.6)); print('atika',[round(c) for c in q.bounds])
for k,l in koso.items():
    g=unary_union([p.buffer(.02,join_style=2) for p,*_ in l])
    if g.area<.4: continue
    A=sum(x[3] for x in l); nn=sum(x[1]*x[3] for x in l)/A; d=sum(x[2]*x[3] for x in l)/A
    FOOT.append(g); S.append(ext(g.buffer(.04,join_style=2),0,14).trim_by_plane(tuple(-nn),-d))
osnova=unary_union(FOOT).buffer(.35,join_style=2).buffer(-.35,join_style=2)
rupe=sorted([Polygon(i) for p in polys(osnova) for i in p.interiors if Polygon(i).area>15],key=lambda p:-p.area)
osnova=cist(unary_union([Polygon(p.exterior) for p in polys(osnova)]),.4)
for r in rupe: print('praznina',round(r.area),[round(x,1) for x in r.bounds])
def praznina(x,y):
    g=next(r for r in rupe if r.contains(Point(x,y)))
    g=g.buffer(1.3,join_style=2).buffer(-2.6,join_style=2).buffer(1.55,join_style=2)      # ravni zidovi bez malih stepenika
    return max(polys(g),key=lambda p:p.area).simplify(.45)
S.append(ext(osnova,0,1.0))
n_=U(S).trim_by_plane((0,0,-1),-11.4) ^ ext(osnova,0,20)
n_=n_-bk(-21.8,-20.8,40.05,41.4,7.6,20)
def presek(m,h):
    g=Polygon()
    for p in sorted([Polygon(p).buffer(0) for p in m.slice(h).to_polygons()],key=lambda p:-p.area): g=g.symmetric_difference(p)
    return g
pod_=[]                                     # zidovi tanji od 0,8 mm iz stare mape se podebljaju za 0,2 mm sa svake strane
for h in np.arange(1.1,11.4,.2):
    g=presek(n_,h); t=[p.buffer(.2,join_style=2) for p in polys(g.difference(g.buffer(-.39,join_style=2).buffer(.42,join_style=2))) if p.area>.3]
    if t: pod_.append(ext(unary_union(t),h-.1,h+.1))
n_=(n_+U(pod_))^ext(osnova,0,20)
D=[]                                        # nove bež stvari
CRV=PLA=D                                   # kuće nemaju boju (odluka vlasnika 24. 12.)
ZEL=[]

# ================= KUĆE (ravni krovovi, atika) =================
def kuca(g,krov,boja=None,at=.8,w=.9):
    """zidovi do krova, ivica krova (atika) u boji zidova iz igre"""
    for p in polys(g):
        if p.area<3: continue
        D.append(ext(p,0,krov)); prsten=p.difference(p.buffer(-w,join_style=2)); (D if boja is None else boja).append(ext(prsten,krov-(0 if boja is None else .4),krov+at))
def kuca_zid(g,krov,boja,zona,at=.8,w=.9):
    """kao kuca(), ali boja samo na delu atike u zoni (zidovi koji su u igri stvarno te boje)"""
    D.append(ext(g,0,krov)); p=g.difference(g.buffer(-w,join_style=2)); b=p.intersection(zona)
    D.append(ext(p.difference(zona),krov,krov+at)); boja.append(ext(b,krov-.4,krov+at))
def tanjir(x,y,h): D.append(Mf.cylinder(1.0,1.1,1.1,40).translate((x,y,h-.2))-Mf.cylinder(1,.65,.65,32).translate((x,y,h+.5)))
def dimnjak(x,y,h,s=.6): D.append(bk(x-s,x+s,y-s,y+s,h-.5,h+1.0))
# mid kuća: bela kuća na severu, plava oko nje
M=praznina(8,24)
sever=Polygon([(-9,40),(14.5,40),(14.5,27.5),(10,22.6),(-9,22.6)]).intersection(M)
kuca(sever,10.4); ost=M.difference(sever)
kuca(ost.intersection(R(-20,40,30.9,60)),9.8); ost=ost.intersection(R(-20,40,-20,30.9)); dimnjak(18.6,40,9.8)
UNUTRA=unary_union([sever.buffer(1.0,join_style=2),R(-20,40,29.9,40)])
kuca_zid(max(polys(ost),key=lambda p:p.area),9.0,PLA,R(-60,60,-60,60).difference(UNUTRA)); D.append(ext(R(-1.8,3.2,16.4,20.8),0,10.0)); PLA.append(ext(R(-1.8,3.2,16.4,20.8).difference(R(-1,2.4,17.2,20)),9.6,10.8))
tanjir(1,28.4,10.4); dimnjak(10.6,29,10.4); dimnjak(17.8,25.6,9.0); dimnjak(8.4,17.6,9.0)
# T kuća (crvena u sredini)
K=praznina(37,15)
kuca(K.intersection(unary_union([R(20,60,22.4,60),R(20,32.1,18.2,60)])),9.0); kuca_zid(R(32.1,45.95,7.4,22.4),10.2,CRV,R(32,46,21.5,23)); kuca(K.intersection(R(20,60,-20,7.4)),9.0)   # crven je u igri samo severni zid srednje kuće
dimnjak(33.4,28.6,9.0); tanjir(41.4,27.6,9.0); tanjir(34.2,17.4,10.2); dimnjak(42,11.2,10.2); D.append(ext(R(33.5,40.5,-1.2,3.6),0,10.0)); dimnjak(42.6,-1.6,9.0)
# kuća između mida i A
C=praznina(15,-8)
kuca(C.intersection(R(-5,11.4,-30,5)),10.2); kuca(C.intersection(R(11.4,21.6,-30,5)),9.0); kuca(C.intersection(R(21.6,40,-30,5)),10.2)
for x,y,h in ((4,-6,10.2),(8.6,-10.6,10.2),(24.6,-10.6,10.2)): dimnjak(x,y,h)
tanjir(16.4,-8.4,9.0); tanjir(27.4,-5.8,10.2)
# CT kuća, sa zasadom palmi ka A
H=praznina(-15,-27); zasad=H.intersection(R(-9.9,0,-60,0)); kc=H.difference(R(-9.9,0,-60,0))
kuca(kc,8.6); D.append(ext(zasad,0,6.2)); D.append(ext(zasad.difference(zasad.buffer(-.8,join_style=2)),6.2,6.8))
vis=Polygon([(-20.6,-34.6),(-20.6,-29.8),(-18.4,-26.6),(-11.4,-26.6),(-11.4,-32.6),(-14.2,-34.6)])
D.append(ext(vis,0,10.2)); PLA.append(ext(vis.difference(vis.buffer(-.9,join_style=2)),9.8,11.0))
D.append(ext(R(-18.6,-14.6,-24.4,-20.6),0,10.2)); tanjir(-12.2,-22.4,8.6); dimnjak(-13.8,-29.8,10.2)
# plava kuća iza B sajta: zid ka sajtu
Z=R(-36.6,-24.0,39.35,40.9); n_=n_-ext(Z.buffer(.3,join_style=2),7.6,20)-ext(R(-36.7,-35,39.5,41.9),7.8,20); D.append(ext(Z,0,9.6)); PLA.append(ext(Z,9.6,10.8))

# ================= B SAJT =================
bx0,bx1,by0,by1=-44.1,-31.9,23.0,35.1; cx,cy=(bx0+bx1)/2,(by0+by1)/2
cisto_b=R(bx0,bx1,by0,by1); n_=n_-ext(cisto_b.buffer(.15,join_style=2),5.2,20); D.append(ext(cisto_b,0,5.2))
CER=8.8                                      # donja strana cerade; mostovi između ćoškova su ~6 mm
for x0 in (bx0+.3,bx1-3.1):
    for y0 in (by0+.3,by1-3.1):
        b=bk(x0,x0+2.8,y0,y0+2.8,5.2,CER); D.append(b)
np.random.seed(4)
def talas(g,a,per,faza=0):                   # blago talasasta ivica platna
    r=g.exterior; N=int(r.length/.35); P=[]
    for i in range(N):
        s=r.length*i/N; p=r.interpolate(s); q=r.interpolate(s+.05); tx,ty=q.x-p.x,q.y-p.y; l=(tx*tx+ty*ty)**.5 or 1
        d=a*np.sin(2*np.pi*s/per+faza); P.append((p.x-ty/l*d,p.y+tx/l*d))
    return Polygon(P).buffer(0)
spolja=talas(Polygon([(bx0-.1,by0-.2),(cx-1,by0+.25),(bx1+.3,by0-.1),(bx1-.2,cy+1),(bx1+.2,by1+.3),(cx+1.5,by1-.2),(bx0-.3,by1+.1),(bx0+.2,cy-1)]).buffer(.5).buffer(-.5),.1,2.3)
otvor=Polygon([(cx-3.6,cy-2.9),(cx-.4,cy-3.6),(cx+3.2,cy-3.2),(cx+3.6,cy+.6),(cx+2.6,cy+3.4),(cx-1.2,cy+3.2),(cx-3.4,cy+3.6)]).buffer(-.7).buffer(.7,16)
otvor=unary_union([otvor,affinity.rotate(R(cx-4.7,cx-3.9,cy+3.0,cy+4.8),-30)])   # poderano mesto
cerada=spolja.difference(otvor)
nabori=[LineString([(bx0+.8,by0+1.0),(cx-1,by0+1.7),(bx1-.9,by0+.9)]),LineString([(bx0+1.0,by1-.9),(cx+1,by1-1.6),(bx1-1.0,by1-1.0)]),
        LineString([(bx0+1.5,by0+3),(bx0+.9,cy),(bx0+1.6,by1-3)]),LineString([(bx1-1.5,by0+3),(bx1-.9,cy),(bx1-1.6,by1-3)])]
zc=ext(cerada,CER,CER+.8)+ext(unary_union([q.buffer(.42) for q in nabori]).intersection(cerada),CER+.8,CER+1.2)
(D if BRAON else ZEL).append(zc)
for a,b_,ug in ((bx1-2.0,by1-1.9,35),(bx0+1.6,by0+4.4,10)): D.append(ext(affinity.rotate(R(a-1.0,a+1.0,b_-.75,b_+.75),ug),CER+.2,CER+1.4))   # limovi na ceradi
n_=n_-bk(-51.9,-50.3,28,33.8,4.8,20); D.append(ext(R(-51.6,-50.6,28.6,33.2),0,5.8))

# ================= SANDUCI (bež, sa letvicama) =================
def sanduk(p,z0,z1):
    c=np.array(p.exterior.coords)[:4]; s=ext(p,z0,z1)
    if min(np.linalg.norm(c[0]-c[1]),np.linalg.norm(c[1]-c[2]))>1.5:
        u=p.buffer(-.45,join_style=2); let=LineString([u.exterior.coords[0],u.exterior.coords[2]]).buffer(.3)
        s=s-ext(u.difference(let),z1-.4,z1+1)
    return s
def kv(x,y,w,h,a): return affinity.rotate(R(x-w/2,x+w/2,y-h/2,y+h/2),a)
KUT=[(kv(-2.5,-33.7,2.4,2.4,32),7.4),(kv(.1,-31.9,2.0,2.0,10),6.6),(kv(6.4,-32.7,2.2,2.2,15),7.4),(kv(8.5,-31.4,1.6,2.4,45),6.6),(kv(8.1,-37.6,2.2,2.2,16),7.4),(kv(6.3,-39.5,2.2,2.2,35),6.6),
     (kv(-10.4,-38.6,2.0,1.6,-6),7.0),(kv(-9.8,-43.2,2.0,2.0,12),7.0),(kv(-8.0,-45.0,1.8,1.8,14),6.4),(kv(24.9,5.9,2.0,2.0,38),6.8),(kv(23.9,3.2,2.0,2.0,-32),6.8),(kv(26.4,2.3,1.9,1.9,2),6.4)]
SAN=[sanduk(p,2.6,h) for p,h in KUT]+[Mf.cylinder(3.4,.65,.65,32).translate((x,y,2.6)) for x,y in ((26.1,4.6),)]
# kombi na B
def kombi():
    rr=lambda x0,x1,w,r,a,b: ext(R(x0,x1,-w/2,w/2).buffer(-r).buffer(r,12),a,b)
    s=rr(-3.1,3.0,2.7,.35,0,1.6)+rr(-3.0,1.5,2.5,.3,1.5,2.8)
    s=s+Mf.hull_points(np.array([(x,y,1.5) for x in (1.3,2.5) for y in (-1.25,1.25)]+[(x,y,2.8) for x in (1.2,1.5) for y in (-1.15,1.15)],float))
    for x in (-2.4,-1.4,-.4,.6): s=s+bk(x-.2,x+.2,-1.0,1.0,2.7,3.2)
    return s
van=R(-49.7,-43.9,40.6,43.6)
n_=n_-ext(van.buffer(.1),6.0,20); D.append(ext(van,0,6.0)); D.append(kombi().rotate((0,0,-6)).translate((-46.8,42.05,6.0)))

for x,y,h in ((-29,13,8.8),(-20.4,19,8.8),(-11.6,-4.6,8.8)): dimnjak(x,y,h)
tanjir(-26.4,12.6,8.8); tanjir(-11.4,-1.4,8.8); D.append(ext(R(-23.2,-19.4,7.2,11.4),0,10.0))
# ================= PALME =================
def palma(x,y,h,r=1.65,faza=0):
    if BRAON: return
    l=[]
    for k in range(7):
        a=2*np.pi*k/7+faza; l.append(Polygon([(0,-.42),(r*.5,-.52),(r*.95,-.3),(r,0),(r*.95,.3),(r*.5,.52),(0,.42)])); l[-1]=affinity.translate(affinity.rotate(l[-1],a,origin=(0,0),use_radians=True),x,y)
    ZEL.append(ext(unary_union(l+[Point(x,y).buffer(.7)]),h,h+.8)); ZEL.append(Mf.cylinder(.4,.6,.45,24).translate((x,y,h+.8)))
for i,y in enumerate((-21.8,-26.6,-31.4)): palma(-8.6,y,6.2,1.7,i*.4)

# ================= SKLAPANJE =================
n=n_+U(D)+U(SAN)
def slovo(i,dx,dy,z0):
    v,f=O[i]; m=mreze(i); q=m.bounding_box(); return Mf.extrude(m.slice((q[2]+q[5])/2).simplify(.02),.8).translate((dx,dy,z0))
q=mreze(3).bounding_box(); slB=slovo(3,cx-(q[0]+q[3])/2,cy-(q[1]+q[4])/2,5.2); slA=slovo(2,0,0,4.8)
def pod(zona,z0):
    cs=[Polygon(p).buffer(0) for p in n.slice(z0+.1).to_polygons()]; pun=Polygon()
    for p in sorted(cs,key=lambda p:-p.area): pun=pun.symmetric_difference(p)
    d=[Polygon(p).buffer(0) for p in n.slice(z0-.1).to_polygons()]; dole=Polygon()
    for p in sorted(d,key=lambda p:-p.area): dole=dole.symmetric_difference(p)
    return cist(zona.intersection(dole.buffer(-.3,join_style=2)).difference(pun.buffer(.35,join_style=2)),.4)
def mreza(zona,z0):
    b=zona.bounds; ln=[]
    for s in (1,-1):
        for k in np.arange(-60,60,3.0/np.sqrt(.5)):
            mx,my=(b[0]+b[2])/2,(b[1]+b[3])/2; ln.append(LineString([(mx+k-60,my-s*60),(mx+k+60,my+s*60)]).buffer(.4,cap_style=2))
    okvir=zona.difference(zona.buffer(-.8,join_style=2)); g=unary_union(ln+[okvir]).intersection(zona)
    return ext(unary_union([p for p in polys(g) if p.area>.5]),z0,z0+.4)
Tz=mreza(pod(R(45.9,55.7,12.4,26.2),4.8),4.8); CTz=mreza(pod(R(-30.0,-23.9,-34.4,-18.6),2.6),2.6)
boje={2:('Slovo A (crvena)',slA,2),3:('Slovo B (crvena)',slB,2),4:('T spawn mrezica (crvena)',Tz,2),5:('CT spawn mrezica (plava)',CTz,3),
      6:('Sanduci (braon)',U(SAN)-ext(R(-60,60,-60,60),0,4.8),4) if BRAON else ('Cerada na B i palme kod A (zelena)',U(ZEL),4)}
n0=n; n=n-U([b[1] for b in boje.values()]); d_=n.decompose(); print('bez delova',len(d_),[round(x.volume(),2) for x in d_][:8]); n=U([x for x in d_ if x.volume()>.5]).simplify(.01)
boje[1]=('Mirage mapa (bez)',n,1)
for i in sorted(boje): m=boje[i][1]; print(boje[i][0],m.status(),round(m.volume()/1000,2),'cm3',m.num_tri(),[round(v,1) for v in m.bounding_box()])
nivoi=sum(len({boje[i][2] for i in boje if abs((s:=boje[i][1].slice(h).area()))>.05})-1 for h in np.arange(.1,12.6,.2)); print('promene boje (minimum, sloj 0,2):',nivoi)

# provera: tanki zidovi (< 0,8 mm) po slojevima
def tanko(m,h):
    g=Polygon()
    for p in sorted([Polygon(p).buffer(0) for p in m.slice(h).to_polygons()],key=lambda p:-p.area): g=g.symmetric_difference(p)
    return [ (round(p.area,2),round(p.centroid.x,1),round(p.centroid.y,1)) for p in polys(g.difference(g.buffer(-.36,join_style=2).buffer(.4,join_style=2))) if p.area>.3]
sve=U([b[1] for b in boje.values()])
for h in np.arange(2.9,11.5,.4):
    q=tanko(sve,h)
    if q: print('tanko na %.1f:'%h,q[:9])
print('delova celine:',len(sve.decompose()))
# ================= 3MF =================
def xml(m):
    g=m.to_mesh(); V=np.asarray(g.vert_properties)[:,:3]; f=np.asarray(g.tri_verts)
    return '\n   <mesh>\n    <vertices>\n'+'\n'.join('     <vertex x="%.4f" y="%.4f" z="%.4f"/>'%tuple(v) for v in V)+'\n    </vertices>\n    <triangles>\n'+'\n'.join('     <triangle v1="%d" v2="%d" v3="%d"/>'%tuple(t) for t in f)+'\n    </triangles>\n   </mesh>\n  '
ids=sorted(boje); Dd={i.filename:z.read(i.filename) for i in z.infolist()}
t=Dd['3D/3dmodel.model'].decode(); STARI=re.search(r'<item objectid="(\d+)"',t).group(1); AID=20
Dd['3D/Objects/object_1.model']=(model[:model.index('<object ')].rstrip()+'\n'+''.join(f'  <object id="{i}" p:UUID="{uuid.uuid4()}" type="model">{xml(boje[i][1])}</object>\n' for i in ids)+' </resources>\n <build/>\n</model>\n').encode()
t=t.replace(f'<object id="{STARI}"',f'<object id="{AID}"').replace(f'<item objectid="{STARI}"',f'<item objectid="{AID}"')
t=re.sub(r'<components>.*?</components>',lambda m:'<components>\n'+''.join(f'    <component p:path="/3D/Objects/object_1.model" objectid="{i}" p:UUID="{uuid.uuid4()}" transform="1 0 0 0 1 0 0 0 1 0 0 0"/>\n' for i in ids)+'   </components>',t,flags=re.S)
Dd['3D/3dmodel.model']=t.encode()
s=Dd['Metadata/model_settings.config'].decode()
s=s.replace(f'<object id="{STARI}">',f'<object id="{AID}">').replace(f'key="object_id" value="{STARI}"',f'key="object_id" value="{AID}"').replace(f'object_id="{STARI}"',f'object_id="{AID}"')
a,b=s.index('    <part '),s.rindex('</part>')+len('</part>\n')
s=s[:a]+''.join(f'''    <part id="{i}" subtype="normal_part">
      <metadata key="name" value="{boje[i][0]}"/>
      <metadata key="matrix" value="1 0 0 0 0 1 0 0 0 0 1 0 0 0 0 1"/>
      <metadata key="source_file" value="mirage.3mf"/>
      <metadata key="source_object_id" value="0"/>
      <metadata key="source_volume_id" value="{i-1}"/>
      <metadata key="extruder" value="{boje[i][2]}"/>
      <mesh_stat face_count="{boje[i][1].num_tri()}" edges_fixed="0" degenerate_facets="0" facets_removed="0" facets_reversed="0" backwards_edges="0"/>
    </part>
''' for i in ids)+s[b:]
s=re.sub(r'<metadata face_count="\d+"/>',f'<metadata face_count="{sum(boje[i][1].num_tri() for i in ids)}"/>',s)
Dd['Metadata/model_settings.config']=s.encode()
if not BRAON: Dd['Metadata/project_settings.config']=Dd['Metadata/project_settings.config'].replace(b'#6B4226',b'#2F5233')
if len(sys.argv)>3: Dd['Metadata/plate_1.png']=open(sys.argv[3],'rb').read()
with zipfile.ZipFile(OUT,'w',zipfile.ZIP_DEFLATED) as o:
    for k,v in Dd.items(): o.writestr(k,v)
