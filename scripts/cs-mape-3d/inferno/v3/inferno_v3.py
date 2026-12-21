"""CS2 Inferno v3 „viši krovovi + kamionet”: iz postojećeg inferno.3mf (v1, već 70/70/60 %) pravi novu verziju:
 - crveni četvorovodni krovovi (glavna zgrada + 2 manja; L zgrada na A), fil. 2
 - bež krov u obliku T kod banane + mali krov na CT, fil. 1
 - plavi kamionet (kabina + otvoren sanduk) na A, fil. 3
 Visine po slikama iz igre (1 mm po Z ~ 52 jedinice; sanduk 64 j. = 1,23 mm). Ukupno 12,8 mm; 4 filamenta.
Upotreba: python3 inferno_v3.py ulaz_v1.3mf izlaz.3mf"""
import sys, re, zipfile, json, numpy as np, manifold3d as m3
from shapely.geometry import Polygon, box
from shapely.geometry.polygon import orient
from shapely.ops import unary_union
SRC, OUT = sys.argv[1], sys.argv[2]
WALL = 7.4                  # vrh ogradnih zidova (dvorišta)
F = .4                      # debljina čela krova
CR_E, CR_R = 10.2, 12.6     # crvene kuće: streha, sleme
T_E, T_R   = 9.6, 11.8      # bež krov kod banane
CT_E, CT_R = 9.0, 10.4      # mali krov na CT
YARD = 6.0                                       # pod unutrašnjih dvorišta
Mf, U = m3.Manifold, lambda l: m3.Manifold.batch_boolean(list(l), m3.OpType.Add)

z = zipfile.ZipFile(SRC); model = z.read('3D/Objects/object_1.model').decode()
objs = re.findall(r'<object id="(\d+)"[^>]*>(.*?)</object>', model, re.S)
P = {}
for oid, b in objs:
    v = np.array(re.findall(r'<vertex x="([^"]+)" y="([^"]+)" z="([^"]+)"', b), np.float32)
    f = np.array(re.findall(r'<triangle v1="(\d+)" v2="(\d+)" v3="(\d+)"', b), np.uint32)
    P[int(oid)] = Mf(m3.Mesh(vert_properties=v, tri_verts=f))
base = P[1]

def B(x0, x1, y0, y1, z0, z1): return Mf.cube((x1-x0, y1-y0, z1-z0)).translate((x0, y0, z0))
def ext(g, z0, z1):
    gs = [g] if g.geom_type == 'Polygon' else [p for p in getattr(g, 'geoms', []) if p.geom_type == 'Polygon']
    out = []
    for p in gs:
        if p.area < .05: continue
        p = orient(p)
        cs = m3.CrossSection([np.array(p.exterior.coords)[:-1]] + [np.array(i.coords)[:-1] for i in p.interiors])
        out.append(Mf.extrude(cs, z1-z0).translate((0, 0, z0)))
    return U(out)
def hip(x0, x1, y0, y1, EAVE, ridge):
    """četvorovodni krov: čelo 0,4 mm + 4 kosine istog nagiba + greben 0,8 mm"""
    w, h = x1-x0, y1-y0; r = min(w, h)/2
    if w >= h: a, b = (x0+r, (y0+y1)/2), (x1-r, (y0+y1)/2)
    else:      a, b = ((x0+x1)/2, y0+r), ((x0+x1)/2, y1-r)
    pts = [(x, y, zz) for x in (x0, x1) for y in (y0, y1) for zz in (EAVE-F, EAVE)] + [(*a, ridge), (*b, ridge)]
    s = Mf.hull_points(np.array(pts, float))
    s += B(min(a[0], b[0])-.4, max(a[0], b[0])+.4, min(a[1], b[1])-.4, max(a[1], b[1])+.4, ridge-.6, ridge+.2)
    return s
def dimnjak(x, y, eave, top, s=2.2, hole=.9):
    return B(x-s/2, x+s/2, y-s/2, y+s/2, eave, top), B(x-hole/2, x+hole/2, y-hole/2, y+hole/2, top-.6, top+1)
def slozi(krovovi, dimnjaci):
    s = U(krovovi)
    for d in dimnjaci: a, r = dimnjak(*d); s = s + a - r
    return s

# ---- osnove krovova (x0,x1,y0,y1) mm, na već skaliranoj mapi
MAIN = (17.6, 26.6, -3.5, 30.7)
R1   = (6.1, 26.4, 18.9, 28.5)      # desna strana se krije u glavnom krovu
R2   = (8.2, 26.4, 10.9, 18.9)
L1, L2 = (20.9, 30.6, -28.9, -9.1), (20.9, 36.9, -16.3, -9.1)
STEM = (-3.2, 8.2, -14.0, 10.8)
BAR  = (-9.9, 17.0, -15.5, -4.9)
WING = (7.7, 17.0, -18.5, -4.9)
CTK  = (22.0, 38.1, 12.2, 18.6)
def sl(e, r, polus, w): return round((e + w/2*(r-e)/polus)*5)/5   # sleme za isti nagib, na 0,2 mm
crveno = slozi([hip(*MAIN, CR_E, CR_R), hip(*R1, CR_E, 12.2), hip(*R2, CR_E, 12.0)],
               [(24.4, 25.6, CR_E, 12.8), (19.9, 5.0, CR_E, 12.8), (9.6, 26.3, CR_E, 12.4), (14.0, 12.9, CR_E, 12.2)]) + \
         slozi([hip(*L1, CR_E, CR_R), hip(*L2, CR_E, sl(CR_E, CR_R, 4.85, 7.2))], [(23.4, -13.6, CR_E, 12.8), (28.1, -23.6, CR_E, 12.8)])
bez = slozi([hip(*STEM, T_E, T_R), hip(*BAR, T_E, sl(T_E, T_R, 5.7, 10.6)), hip(*WING, T_E, sl(T_E, T_R, 5.7, 9.3))],
            [(-0.4, 4.6, T_E, 12.0), (4.9, -11.8, T_E, 12.0)]) + (hip(*CTK, CT_E, CT_R) - B(17.0, 26.6, 0, 40, 0, 20))

# ---- čišćenje starih ravnih blokova
bx = lambda r: box(r[0], r[2], r[1], r[3])
sec = [Polygon(np.array(p)) for p in base.slice(8.2).to_polygons()]
def komp(x, y):
    from shapely.geometry import Point
    c = [p.buffer(0) for p in sec if p.is_valid and p.contains(Point(x, y)) and p.exterior.is_ccw]
    return max(c, key=lambda p: p.area)
blok = komp(0, 0).intersection(box(-13, -19, 26.65, 32)).buffer(-.25).buffer(.25)
krov2d = unary_union([bx(r) for r in (MAIN, R1, R2, STEM, BAR, WING, CTK)])
L2d = unary_union([bx(L1), bx(L2)])
zona = unary_union([blok, krov2d]).buffer(1.6, join_style=2).difference(box(26.65, -20, 60, 12.0)).difference(box(-13, 11.8, 5.5, 40))
BAN = Polygon([(-3.2,-4.9),(-7.4,-4.9),(-8.2,1.6),(-3.9,10.8),(-3.2,10.8)])   # zgrada uz bananu: čist zid
blok = unary_union([blok.difference(box(-13,-4.9,-3.2,12)), BAN, box(8.2,9.5,10,11)])
dvor = blok.buffer(-1.3, join_style=2).difference(krov2d)
dvor = dvor.buffer(-.8, join_style=2).buffer(.8, join_style=2)
print('dvorista', [(round(p.area), [round(b, 1) for b in p.bounds]) for p in getattr(dvor, 'geoms', [dvor])])
n = base
n -= ext(zona, WALL, 20)                              # sve iznad zida
n -= ext(L2d.buffer(1.0, join_style=2), WALL, 20)
n -= B(19.0, 20.9, -29.5, -9.0, 6.2, 20)              # ostaci (žice, pilastri) uz L zgradu
n -= B(26.65, 29.75, -3.6, 8.05, 6.1, 20)             # otkriven prolaz CT–Arch
n -= B(26.6, 39.0, 11.0, 12.2, WALL, 20) + B(26.6, 26.9, 8.0, 12.0, WALL, 20)   # tanke žice uz krov na CT
n += ext(Polygon([(-1.6,-15.4),(7.7,-15.4),(7.7,-16.6),(3,-16.0)]), 4.0, 7.0)   # prorez iza zida na midu
n += ext(unary_union([krov2d, L2d, BAN, box(8.2,9.5,10,11)]).buffer(-.01), 4.0, WALL)  # puno ispod krova: bez podupirača
n -= ext(dvor, YARD, 20)
# zidovi kuća do strehe
U2 = lambda *r: unary_union([bx(q) for q in r])
n += ext(U2(STEM, BAR, WING), 4.0, T_E-F) + B(26.5, CTK[1], CTK[2], CTK[3], 4.0, CT_E-F) + ext(U2(MAIN, R1, R2, L1, L2), 4.0, CR_E-F)

# ---- kamionet (plavi) na A: okrenut 180° po želji vlasnika: sanduk prema midu (-x), kabina na drugu stranu (+x)
AX, AY, AR = 32.25, -33.4, 180.0
FL = 5.32
n -= B(28.8, 35.35, -35.2, -31.9, FL, WALL+3)
def rr(x0, x1, w, r, z0, z1):
    return ext(box(x0, -w/2, x1, w/2).buffer(-r).buffer(r, 12), z0, z1)
sasija = rr(-2.8, 3.1, 2.1, .2, FL-.4, FL+.8)
hauba  = rr(-2.95, -1.4, 2.3, .45, FL-.4, FL+1.2)                      # hauba
kab = rr(-2.0, -.35, 2.5, .12, FL-.4, FL+1.4) + Mf.hull_points(np.array(  # kabina: kos vetrobran, ravan krov
      [(x, y, FL+1.4) for x in (-2.0, -.35) for y in (-1.25, 1.25)] + [(x, y, FL+2.4) for x in (-1.45, -.4) for y in (-1.08, 1.08)], float))
sanduk = rr(.05, 3.3, 2.9, .1, FL+.4, FL+1.6) - B(.55, 2.8, -.95, .95, FL+.8, 9)   # stranice 0,5 mm
tockovi = U([Mf.cylinder(2.7, .5, .5, 32, True).rotate((90, 0, 0)).translate((x, 0, FL+.35)) for x in (-1.9, 2.1)])
auto = (sasija + hauba + kab + sanduk + tockovi).trim_by_plane((0, 0, 1), FL-.4)
auto = auto.rotate((0, 0, AR)).translate((AX, AY, 0))

P[6] = U([c for c in (P[6] - ext(L2d.buffer(.3), WALL, 20)).decompose() if c.volume() > .01])      # stari braon vrh sanduka je virio kroz novi krov
n = n + (bez - crveno)
n = n - crveno - auto
ost = U([P[i] for i in range(2, 8)])
print('preklop sa starim delovima', round((crveno ^ ost).volume(), 3), round((auto ^ ost).volume(), 3), round((n ^ ost).volume(), 3))
def cist(m, minv=.5):                                # izbaci mrvice odvojene od mape
    d = m.decompose(); k = [x for x in d if x.volume() > minv]
    print(' delova', len(d), '->', len(k), [round(x.volume(), 2) for x in k if x.volume() < 5]); return U(k)
crveno -= ost
n = cist(n - ost)
print('mapa', round(P[1].volume()), '->', round(n.volume()), 'krov', round(crveno.volume()), 'auto', round(auto.volume(), 1), n.bounding_box())
P[1] = n

# ---- upis 3MF
def xml(m):
    g = m.to_mesh(); V = np.asarray(g.vert_properties)[:, :3]; F = np.asarray(g.tri_verts)
    return ('\n   <mesh>\n    <vertices>\n' + '\n'.join('     <vertex x="%.4f" y="%.4f" z="%.4f"/>' % tuple(v) for v in V) +
            '\n    </vertices>\n    <triangles>\n' + '\n'.join('     <triangle v1="%d" v2="%d" v3="%d"/>' % tuple(t) for t in F) +
            '\n    </triangles>\n   </mesh>\n  '), len(F)
novi = {8: ('Krovovi (crvena)', crveno, 2), 9: ('Kamionet na A sajtu (plava)', auto, 3)}
AID = 20
parts = {i: xml(P[i])[0] if i in (1, 6) else dict((int(a), b) for a, b in objs)[i] for i in P}
import uuid
body = ''.join(f'  <object id="{i}" p:UUID="{uuid.uuid4()}" type="model">{b}</object>\n' for i, b in parts.items())
body += ''.join(f'  <object id="{i}" p:UUID="{uuid.uuid4()}" type="model">{xml(m)[0]}</object>\n' for i, (_, m, _) in novi.items())
head = model[:model.index('<object ')].rstrip() + '\n'
D = {i.filename: z.read(i.filename) for i in z.infolist()}
D['3D/Objects/object_1.model'] = (head + body + ' </resources>\n <build/>\n</model>\n').encode()
t = D['3D/3dmodel.model'].decode().replace('<object id="8"', f'<object id="{AID}"').replace('<item objectid="8"', f'<item objectid="{AID}"')
t = t.replace('   </components>', ''.join(f'    <component p:path="/3D/Objects/object_1.model" objectid="{i}" p:UUID="{uuid.uuid4()}" transform="1 0 0 0 1 0 0 0 1 0 0 0"/>\n' for i in novi) + '   </components>')
D['3D/3dmodel.model'] = t.encode()
s = D['Metadata/model_settings.config'].decode()
s = s.replace('<object id="8">', f'<object id="{AID}">').replace('key="object_id" value="8"', f'key="object_id" value="{AID}"').replace('object_id="8"', f'object_id="{AID}"')
s = re.sub(r'(<part id="1".*?face_count=")\d+', lambda m: m.group(1)+str(n.num_tri()), s, count=1, flags=re.S)
add = ''.join(f'''    <part id="{i}" subtype="normal_part">
      <metadata key="name" value="{nm}"/>
      <metadata key="matrix" value="1 0 0 0 0 1 0 0 0 0 1 0 0 0 0 1"/>
      <metadata key="source_file" value="inferno.3mf"/>
      <metadata key="source_object_id" value="0"/>
      <metadata key="source_volume_id" value="{i-1}"/>
      <metadata key="extruder" value="{e}"/>
      <mesh_stat face_count="{m.num_tri()}" edges_fixed="0" degenerate_facets="0" facets_removed="0" facets_reversed="0" backwards_edges="0"/>
    </part>
''' for i, (nm, m, e) in novi.items())
k = s.rindex('</part>')+len('</part>\n'); s = s[:k]+add+s[k:]
D['Metadata/model_settings.config'] = s.encode()
if len(sys.argv) > 3: D['Metadata/plate_1.png'] = open(sys.argv[3], 'rb').read()
with zipfile.ZipFile(OUT, 'w', zipfile.ZIP_DEFLATED) as o:
    for k_, v_ in D.items(): o.writestr(k_, v_)
