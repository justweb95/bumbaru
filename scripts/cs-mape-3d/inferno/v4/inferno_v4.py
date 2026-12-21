"""CS2 Inferno v4 „čista”: cela mapa nacrtana iznova (ravni zidovi, pravi uglovi) po merama v1/v3.
Nema mreže iz igre; sve su prizme i ravni, visine na 0,2 mm. Kutija iz v1 služi samo kao omot 3MF-a (podešavanja, slova A i B).
Upotreba: python3 inferno_v4.py v1.3mf izlaz.3mf [slicica.png]"""
import sys, re, zipfile, uuid, numpy as np, manifold3d as m3
from shapely.geometry import Polygon, LineString, Point, box
from shapely.geometry.polygon import orient
from shapely.ops import unary_union
from shapely import affinity
SRC, OUT = sys.argv[1], sys.argv[2]
Mf = m3.Manifold
def U(l): return Mf.batch_boolean(list(l), m3.OpType.Add)
TOP = 10.4                                   # ravni krovovi
S, FOOT = [], []                             # delovi mape, osnove

def polys(g): return [g] if g.geom_type == 'Polygon' else [p for p in getattr(g, 'geoms', []) if p.geom_type == 'Polygon']
def ext(g, z0, z1):
    out = []
    for p in polys(g):
        if p.area < .02: continue
        p = orient(p)
        out.append(Mf.extrude(m3.CrossSection([np.array(p.exterior.coords)[:-1]] + [np.array(i.coords)[:-1] for i in p.interiors]), z1-z0).translate((0, 0, z0)))
    return U(out)
def R(x0, x1, y0, y1): return box(x0, y0, x1, y1)
def flat(g, z, z0=0.):
    if isinstance(g, (list, tuple)): g = Polygon(g)
    if z0 == 0: FOOT.append(g)
    S.append(ext(g, z0, z)); return g
def B(x0, x1, y0, y1, z, z0=0.): return flat(R(x0, x1, y0, y1), z, z0)
def zid(pts, z, w=.8): return flat(LineString(pts).buffer(w/2, cap_style=3, join_style=2), z)
def nagib(g, osa, c0, z0, c1, z1):
    """ravan nagib duž ose x ili y: z0 na c0, z1 na c1"""
    if isinstance(g, (list, tuple)): g = Polygon(g)
    FOOT.append(g); k = (z1-z0)/(c1-c0); d = z0-k*c0
    n = (-k, 0, 1) if osa == 'x' else (0, -k, 1); L = np.linalg.norm(n)
    S.append(ext(g, 0, 20).trim_by_plane((-n[0]/L, -n[1]/L, -n[2]/L), -d/L))
def profil(x0, x1, y0, y1, osa, tacke):
    """krov sa presekom zadatim tačkama (koordinata, visina), izvučen duž druge ose"""
    FOOT.append(R(x0, x1, y0, y1)); P = [(tacke[0][0], 0)] + list(tacke) + [(tacke[-1][0], 0)]
    for (a, za), (b, zb) in zip(tacke[:-1], tacke[1:]):
        q = [(a, 0), (a, za), (b, zb), (b, 0)]
        S.append(Mf.hull_points(np.array([(x, c, z) if osa == 'y' else (c, y, z) for c, z in q for x, y in ((x0, y0), (x1, y1))], float)))
def bk(x0, x1, y0, y1, z0, z1): return Mf.cube((x1-x0, y1-y0, z1-z0)).translate((x0, y0, z0))

# ================= TLO =================
flat([(-54.6,-12.6),(-44.6,-12.0),(-44.6,-29.8),(-46.3,-29.8),(-46.3,-36),(-55.2,-36),(-55.2,-34.2),(-54.8,-25),(-54.4,-19),(-55.2,-15.5),(-55.8,-13.4),(-54.6,-12.6)][:-1], 1.4)  # T spawn
nagib(R(-54.2, -51.6, -38.6, -34.6), 'y', -34.6, 1.4, -38.6, 3.0)
flat([(-54.2,-38.4),(-46.5,-38.2),(-46.5,-43),(-48.2,-43),(-52.8,-40.2)], 3.0)
B(-34.6, -22.9, -23.2, -11.0, 2.2); B(-34.6, -28.0, -44.2, -23.2, 2.8)                 # ispod rampe
nagib(R(-23.0, -8.0, -22.6, -9.0), 'x', -23, 2.2, -10.5, 4.4); nagib(R(-28.1, 2.0, -39.4, -31.6), 'x', -28, 2.8, 2, 4.6)
nagib(R(-10.5, 2.0, -22.6, -15.0), 'x', -10.5, 4.4, 2, 4.6)
B(1.9, 8.4, -51.0, -15.0, 4.6); flat([(-7.8,-46),(-7.8,-49),(-5.3,-49),(-5.3,-50),(4.2,-51.5),(8.4,-51.5),(8.4,-46)], 4.6)
nagib(R(8.3, 17.1, -23.0, -15.2), 'x', 8.3, 4.6, 16.3, 5.4)
nagib(R(-14, -3, -12, 0.1), 'y', -11, 4.4, 0, 4.8); B(-16.5, -11.9, -2.4, 0.1, 4.8); nagib(R(-16.4, 8.4, 0, 12.1), 'y', 0, 4.8, 12, 5.4)   # banana
B(-13, 18, 12, 37.4, 5.4); flat([(12,7.9),(43.5,7.9),(45.6,12.4),(46.4,18),(46.6,24),(46.6,31.5),(44,37),(12,37)], 5.4)                                    # vrh banane, CT
flat([(45.5,22.4),(50.7,22.4),(52.7,28.4),(45.5,28.4)], 5.4)
B(-10.5, 0.6, 24.2, 41.2, 6.0); B(-5.2, 1.2, 41.0, 51.2, 6.0); B(1.1, 6.4, 44.6, 51.2, 5.4)                # B sajt
B(26.6, 29.8, -3.7, 8.1, 6.0); B(15.7, 20.95, -10.0, -3.4, 5.8); B(20.9, 42.5, -9.6, -3.4, 5.8)             # prolaz, A sajt
nagib(R(16.2, 20.95, -18, -9.9), 'y', -10, 5.8, -16, 5.4); B(16.2, 42.3, -35.5, -15.9, 5.4); B(36.3, 42.4, -23.0, -9.4, 5.8)
nagib(R(36.3, 42.4, -27, -23), 'y', -23, 5.8, -27, 5.4); B(30.5, 36.4, -29.1, -16.2, 6.0)
flat([(42.3,-9.5),(48.9,-9.5),(50.1,-11.5),(42.3,-11.5)], 6.0)
B(33.6, 48.0, -44.2, -35.4, 4.4); flat([(33.6,-44),(48,-44),(43,-45.2),(33.6,-45.4)], 4.4); B(42.6, 47.0, -40, -32.2, 4.4)   # pit
nagib(R(36.6, 42.4, -40, -34.6), 'y', -34.6, 5.4, -40, 4.4)

# ================= T STRANA =================
B(-47.8, -42.4, -12.1, -7.4, 7.0); B(-46.3, -34.3, -26.4, -10.9, 7.0); B(-44.6, -34.3, -30, -26.2, 7.0); B(-46.3, -34.3, -38.4, -29.8, 7.0); B(-47.0, -34.3, -44.2, -38.3, 7.0)
nagib(R(-34.4, -33.5, -17.4, -10.9), 'x', -34.4, 6.2, -33.5, 5.8) if 0 else B(-34.4, -33.4, -17.4, -10.9, 5.8)
B(-49.0, -47.8, -11.6, -7.7, 3.8); B(-34.4, -33.4, -26.5, -22.9, 6.4)
nagib(R(-50.8, -46.3, -38.3, -31.7), 'x', -50.8, 4.8, -46.3, 5.6); B(-51.8, -50.7, -38.3, -33.6, 4.2)
B(-56.0, -54.0, -38.4, -34.2, 2.8)
zid([(-48.4,-11.7),(-55.3,-13.4),(-54.6,-19),(-55.0,-34.3)], 3.0); zid([(-54.2,-38.6),(-52.9,-40.4),(-46.8,-43.7)], 3.8)
B(-34.6, -28.6, -44.6, -43.8, 3.8)
# sever od rampe
B(-33.5, -27.1, -13.6, -4.6, TOP); B(-27.2, -20.9, -7.8, -4.6, TOP); B(-21, -17, -11.3, -4.6, TOP); B(-18.7, -13.7, -6.6, -2.0, TOP)
nagib(R(-17.05, -12.3, -11.3, -6.5), 'x', -17, TOP, -12.3, 9.4); B(-13.8, -12.3, -6.6, -2.0, 9.4)
B(-27.2, -20.9, -11.4, -7.7, 7.6); B(-20.4, -17.8, -12.1, -11.2, 8.8); B(-26.9, -24.6, -12.7, -11.3, 3.4)
B(-28.6, -24.3, -22.2, -20.5, 3.4); B(-28.6, -24.3, -20.6, -19.6, 3.0); B(-28.6, -24.3, -19.7, -18.6, 2.6)
profil(-24.3, -13.3, -22.2, -14.7, 'x', [(-24.3, 6.8), (-18.8, 8.8), (-13.3, 6.8)])
for y in (-20.6, -16.2): B(-19.5, -18.1, y-.6, y+.6, 9.4)
# apartmani
nagib(R(-29.5, -26.2, -31.9, -22.4), 'x', -29.5, 8.4, -26.2, 9.6)
profil(-26.3, -16.6, -32.0, -22.0, 'y', [(-32.0, 9.6), (-29.8, TOP), (-24.4, TOP), (-22.0, 9.6)])
profil(-16.7, -7.5, -29.1, -22.2, 'y', [(-29.1, 9.4), (-25.6, 10.2), (-22.2, 9.4)]); B(-16.7, -7.5, -32.8, -29.0, 6.4)
profil(-7.6, 3.1, -32.2, -21.5, 'y', [(-32.2, 8.4), (-25.4, TOP), (-21.5, 9.6)]); B(-5.5, -1.8, -30.8, -25.4, TOP)
# južni blok
flat([(-28.6,-47.8),(-24.4,-47.8),(-24.4,-47.0),(-21,-47.0),(-21,-45.8),(-16.6,-45.8),(-16.6,-44.8),(-7.7,-44.8),(-7.7,-38.8),(-28.6,-38.8)], TOP)
nagib(R(-29.2, -24.7, -41.0, -38.0), 'y', -41, TOP, -38, 9.6); profil(-16.8, -7.7, -38.9, -37.2, 'y', [(-38.9, TOP), (-37.2, 9.8)])
B(-7.8, 4.0, -46.4, -39.0, TOP); B(3.9, 5.9, -42.9, -39.6, TOP); B(0.4, 3.0, -39.1, -38.0, 9.6); B(-7.2, -5.0, -39.1, -37.8, 7.6)
B(-5.3, -4.4, -50.0, -46.3, TOP); B(0.4, 1.3, -50.2, -46.3, 8.0)
# most preko rampe (prolaz ispod ostaje) i lukovi
MOST = ext(R(-24.5, -20.6, -39.0, -31.8), 5.4, 6.4) + ext(unary_union([R(-24.5, -23.7, -39, -31.8), R(-21.4, -20.6, -39, -31.8)]), 6.3, 7.0)
LUK = ext(R(-20.4, -19.4, -14.9, -11.2), 5.8, 7.2) + ext(R(-12.4, -9.8, -10.3, -9.3), 6.2, 7.6)
S += [MOST, LUK]
# mid – A
flat([(8.3,-51.65),(8.9,-51.65),(13.4,-49.6),(16.4,-49.6),(16.4,-22.7),(8.3,-22.7)], TOP); B(11.4, 14.2, -22.8, -21.8, 9.0)
B(7.3, 8.4, -36.6, -33.7, 7.8); B(7.3, 8.4, -42.6, -39.7, 7.8)
for i in range(6): B(6.4, 8.4, -30.9, -26.2-.7*i, 4.8+.2*i)
nagib(R(16.3, 21.4, -35.4, -31.8), 'y', -35.4, 8.8, -31.8, 7.8)
flat([(16.3,-39.8),(16.3,-35.3),(31,-35.3),(31,-38.2),(33.7,-38.2),(33.7,-45.6),(28,-45.6),(28,-38.4),(17.4,-38.4),(17.4,-39.8)], TOP)
B(16.3, 28.1, -41.1, -38.3, 7.8); B(16.3, 28.1, -41.8, -41.0, TOP); B(30.9, 35.0, -38.3, -35.3, 7.8); B(33.6, 35.0, -41.2, -38.2, 7.8)
B(35.8, 36.6, -38.8, -35.0, 6.0); B(34.9, 36.6, -35.8, -35.0, 6.0)
zid([(33.6,-45.0),(43.0,-45.0),(47.6,-43.8),(47.6,-39.8)], 6.8)
# graveyard
gy = R(42.2, 47.6, -32.4, -18.8).difference(R(42.2, 44.0, -29.4, -24.0)); flat(gy, 7.0); B(42.2, 44.1, -29.4, -27.9, 5.4)
for i in range(8): B(42.2, 44.1, -28.0+.5*i, -24.0, 5.6+.2*i)
B(44.0, 44.8, -30.2, -24.0, 7.6); B(42.2, 44.8, -30.2, -29.4, 7.6); B(42.2, 43.0, -27.9, -18.8, 7.6); B(42.2, 47.2, -32.4, -31.6, 7.6); B(42.2, 43.0, -37.0, -31.7, 6.8)
flat([(41.9,-11.3),(52.1,-11.3),(52.1,-23.4),(46.1,-23.4),(46.1,-18.8),(41.9,-18.8)], TOP)
nagib(R(46.8, 48.7, -39.8, -28.9), 'x', 46.8, 9.6, 48.7, TOP); B(48.6, 56.0, -39.8, -28.9, TOP); B(47.4, 48.2, -29.0, -23.3, 7.8)
# library / arch
flat([(29.75,-3.5),(29.75,8.0),(43.4,8.0),(43.4,4.0),(46.9,4.0),(46.9,0.2),(48.8,0.2),(48.8,-9.7),(42.4,-9.7),(42.4,-3.5)], TOP)

# ================= CT =================
B(26.5, 33.6, 7.9, 12.3, 6.0); B(27.5, 29.4, 8.5, 10.4, 6.4); S.append(Mf.cylinder(1.6, .5, .5, 32).translate((28.45, 9.45, 6.2)))
S.append(Mf.cylinder(1.0, 1.35, 1.35, 64).translate((31.4, 26.9, 5.2)) - Mf.cylinder(1, .75, .75, 48).translate((31.4, 26.9, 5.8)))   # bunar
B(34.7, 37.9, 32.6, 35.6, 6.0); B(34.7, 37.9, 31.4, 32.7, 5.8); B(34.7, 37.9, 30.2, 31.5, 5.6)
flat([(32.2,37.9),(36.2,33.9),(38.2,35.9),(39.7,34.4),(39.7,31.2),(46.8,31.2),(46.8,35.2),(44.8,35.2),(44.8,38.0),(36.9,45.9),(35.1,44.1),(36.75,42.45)], TOP)
zid([(26.0,37.0),(33.0,37.0)], 6.8); zid([(39.8,31.4),(39.8,29.3),(45.7,28.2),(46.4,31.4)], 7.4); zid([(45.7,28.2),(51.2,28.2)], 7.4)
zid([(46.3,24.0),(46.2,18.0),(45.5,12.5),(43.5,7.9)], 7.0)

# ================= CRKVA, B =================
S.append(Mf.cylinder(TOP, 6.35, 6.35, 128).translate((20.65, 42.2, 0))); FOOT.append(Point(20.65, 42.2).buffer(6.35, 32)); B(19.6, 21.2, 34.8, 37.5, 7.4)
unutra = unary_union([R(0.2, 6.3, 38.2, 43.7), R(6.2, 10.7, 34.2, 48.5), R(10.6, 17.0, 38.2, 43.7)])
crkva = unary_union([R(-1.0, 6.4, 37.1, 44.9), R(5.2, 12.0, 33.4, 49.6), R(10, 18, 37.1, 44.8)])
flat(crkva.difference(unutra), TOP); flat(unutra, 5.4); B(0.1, 6.3, 38.1, 43.8, 6.0); B(6.2, 7.4, 38.2, 43.7, 5.6); B(5.2, 12.0, 32.1, 33.5, 9.6)
for q in ((3.7,5.0,42.2,43.5,7.0),(3.7,5.0,38.4,39.7,7.0),(6.9,8.3,36.2,37.4,6.6)): B(*q)
B(-14.5, -10.4, 23.5, 41.8, TOP); B(-14.4, -11.8, 41.7, 43.2, 6.0); B(-11.0, -4.6, 41.0, 41.9, TOP); B(-5.5, -4.6, 41.0, 48.3, TOP)
zid([(-5.05,48.0),(-5.05,51.2),(6.4,51.2),(6.4,49.4)], 7.6, .9); B(0.5, 1.3, 48.2, 51.0, 6.8)
flat([(-18.1,17.1),(-11.6,17.1),(-11.6,15.6),(-6.3,15.6),(-6.3,22.8),(2.4,22.8),(2.4,24.3),(-10.4,24.3),(-10.4,23.7),(-18.1,23.7)], TOP)
nagib(R(-6.4, 2.4, 16.9, 22.9), 'y', 22.9, TOP, 16.9, 8.8); B(-0.4, 0.8, 18.4, 19.6, 10.4)
B(0.3, 1.1, 24.2, 29.4, 6.8); B(0.3, 1.1, 33.0, 37.2, 6.8)                             # ograda B sajta, otvor u sredini
B(-2.3, -1.2, 38.4, 41.0, 6.8); B(-0.8, 0.3, 34.6, 36.9, 6.8); B(-5.4, -4.2, 24.3, 25.9, 7.6)

# ================= BANANA =================
d = np.array([-.443, -.897]); q = np.array([-.897, .443])                              # pravac zida uz stepenice
A0 = np.array([-10.2, 8.3]); pt = lambda s, t: tuple(A0 + d*s + q*t)
flat([(-16.5,17.2),(-5.9,17.2),pt(0,0),pt(0,2.9),pt(6.4,2.9),(-16.5,pt(6.4,2.9)[1])], 7.4)
for i in range(6): flat([pt(0,0),pt(0,2.9),pt(6.4-1.06*i,2.9),pt(6.4-1.06*i,0)], 5.2+.4*i)
zid([(-6.1,16.8), pt(8.2,0)], 7.8); zid([(-16.6,17.2),(-16.6,8.0),(-16.1,1.0),(-16.1,-2.2)], 8.4)
flat([pt(5.0,-.6),pt(5.0,-1.7),pt(8.2,-1.7),pt(8.2,-.6)], 5.8)                          # trupci
for x, y in ((-5.6,15.1),(-4.4,14.6),(-3.2,14.9)): S.append(Mf.cylinder(1.2, .5, .5, 32).translate((x, y, 5.2)))

# ================= KUĆE SA KROVOVIMA (kao v3) =================
F, CR_E, CR_R, T_E, T_R, CT_E, CT_R, WALL, YARD = .4, 10.2, 12.6, 9.6, 11.8, 9.0, 10.4, 7.4, 6.0
def hip(x0, x1, y0, y1, e, r):
    w, h = x1-x0, y1-y0; k = min(w, h)/2
    a, b = ((x0+k, (y0+y1)/2), (x1-k, (y0+y1)/2)) if w >= h else (((x0+x1)/2, y0+k), ((x0+x1)/2, y1-k))
    s = Mf.hull_points(np.array([(x, y, z) for x in (x0, x1) for y in (y0, y1) for z in (e-F, e)] + [(*a, r), (*b, r)], float))
    return s + bk(min(a[0],b[0])-.4, max(a[0],b[0])+.4, min(a[1],b[1])-.4, max(a[1],b[1])+.4, r-.6, r+.2)
def slozi(k, dim):
    s = U(k)
    for x, y, e, t in dim: s = s + bk(x-1.1, x+1.1, y-1.1, y+1.1, e, t) - bk(x-.45, x+.45, y-.45, y+.45, t-.6, t+1)
    return s
def sl(e, r, polus, w): return round((e + w/2*(r-e)/polus)*5)/5
MAIN, R1, R2 = (17.6, 26.6, -3.5, 30.7), (6.1, 26.4, 18.9, 28.5), (8.2, 26.4, 10.9, 18.9)
L1, L2 = (20.9, 30.6, -28.9, -9.1), (20.9, 36.9, -16.3, -9.1)
STEM, BAR, WING, CTK = (-3.2, 8.2, -14.0, 10.9), (-9.9, 17.0, -15.5, -4.9), (7.7, 17.0, -18.5, -4.9), (22.0, 38.1, 12.2, 18.6)
crveno = slozi([hip(*MAIN, CR_E, CR_R), hip(*R1, CR_E, 12.2), hip(*R2, CR_E, 12.0)], [(24.4, 25.6, CR_E, 12.8), (19.9, 5.0, CR_E, 12.8), (9.6, 26.3, CR_E, 12.4), (14.0, 12.9, CR_E, 12.2)]) + \
         slozi([hip(*L1, CR_E, CR_R), hip(*L2, CR_E, sl(CR_E, CR_R, 4.85, 7.2))], [(23.4, -13.6, CR_E, 12.8), (28.1, -23.6, CR_E, 12.8)])
bez = slozi([hip(*STEM, T_E, T_R), hip(*BAR, T_E, sl(T_E, T_R, 5.7, 10.6)), hip(*WING, T_E, sl(T_E, T_R, 5.7, 9.3))], [(-0.4, 4.6, T_E, 12.0), (4.9, -11.8, T_E, 12.0)]) \
      + (hip(*CTK, CT_E, CT_R) - bk(17.0, 26.6, 0, 40, 0, 20))
for r in (MAIN, R1, R2, L1, L2): B(*r, CR_E-F)
for r in (STEM, BAR, WING): B(*r, T_E-F)
B(26.5, *CTK[1:], CT_E-F)
BAN = Polygon([(-3.2,-4.9),(-7.4,-4.9),(-8.2,1.6),(-3.9,10.9),(-3.2,10.9)])
flat(BAN.difference(BAN.buffer(-1.2, join_style=2).union(R(-4.6, -3, -4.9, 7.0))), WALL); flat(BAN, YARD)      # dvorište kod banane
B(8.1, 17.7, -5.0, 11.0, YARD); B(14.6, 17.7, -3.5, -2.5, WALL); B(16.2, 17.0, -5.0, -2.5, WALL)
B(-4.6, -1.8, -16.6, -15.4, 7.2); B(-1.9, 7.8, -16.3, -15.4, 6.6)

# ================= SASTAVLJANJE BEŽ DELA =================
osnova = unary_union(FOOT).buffer(.35, join_style=2).buffer(-.35, join_style=2)
osnova = unary_union([Polygon(p.exterior) for p in polys(osnova)])
print('osnova: delova', len(polys(osnova)), 'okvir', [round(v, 2) for v in osnova.bounds], 'mm2', round(osnova.area))
n = ext(osnova, 0, 1.4) + U(S) + bez
n = n - bk(10.6, 17.0, 38.2, 43.7, 5.4, 20) + bk(15.7, 17.1, 42.3, 43.8, 5.3, 7.2)   # prostorija crkve zalazi u kulu

# ================= DELOVI U BOJI =================
z = zipfile.ZipFile(SRC); model = z.read('3D/Objects/object_1.model').decode()
objs = dict((int(a), b) for a, b in re.findall(r'<object id="(\d+)"[^>]*>(.*?)</object>', model, re.S))
def slovo(i, zz, dx, z0):
    b = objs[i]; v = np.array(re.findall(r'<vertex x="([^"]+)" y="([^"]+)" z="([^"]+)"', b), np.float32); f = np.array(re.findall(r'<triangle v1="(\d+)" v2="(\d+)" v3="(\d+)"', b), np.uint32)
    return Mf.extrude(Mf(m3.Mesh(vert_properties=v, tri_verts=f)).slice(zz).simplify(.02), .6).translate((dx, 0, z0))
slA, slB = slovo(2, 6.0, 1.5, 5.8), slovo(3, 6.1, 0, 6.0)
def mreza(zona, z0):
    b = zona.bounds; L = 60; ln = []
    for s in (1, -1):
        for k in np.arange(-60, 60, 3.0/np.sqrt(.5)):
            cx, cy = (b[0]+b[2])/2, (b[1]+b[3])/2; ln.append(LineString([(cx+k-L, cy-s*L), (cx+k+L, cy+s*L)]).buffer(.4, cap_style=2))
    g = unary_union(ln).intersection(zona); return ext(unary_union([p for p in polys(g) if p.area > .5]), z0, z0+.4)
tlo = lambda zona, z0: zona.difference(unary_union([Polygon(p) for p in n.slice(z0+.1).to_polygons()]).buffer(.35, join_style=2))
def presek(zona, z0):
    cs = [Polygon(p) for p in n.slice(z0+.1).to_polygons()]; puno = Polygon()
    for p in sorted(cs, key=lambda p: -p.area): puno = puno.symmetric_difference(p.buffer(0))
    return zona.difference(puno.buffer(.35, join_style=2))
T = mreza(presek(R(-54.8, -46.0, -34.4, -12.4), 1.4), 1.4)
def sanduk(cx, cy, w, h, z0, z1, a=0):
    s = bk(-w/2, w/2, -h/2, h/2, z0, z1) - bk(-w/2+.5, w/2-.5, -h/2+.5, h/2-.5, z1-.2, z1+1)
    return s.rotate((0, 0, a)).translate((cx, cy, 0))
braon = U([sanduk(-9.1, 39.7, 2.5, 2.5, 6, 8.4), sanduk(-0.9, 25.5, 2.3, 2.3, 6, 8.4), sanduk(-1.3, 27.6, 1.5, 1.5, 6, 7.2),
           sanduk(32.3, -22.6, 2.3, 2.3, 6, 7.4), sanduk(34.9, -26.9, 2.3, 2.3, 6, 8.4), sanduk(34.1, -17.2, 2.3, 1.7, 6, 7.4), Mf.cylinder(1.2, .6, .6, 40).translate((32.7, -26.9, 6))])
def cetvorolist(r): return unary_union([Point(-5.7+a, 31.6+b).buffer(r, 32) for a, b in ((1.5,0),(-1.5,0),(0,1.5),(0,-1.5))])
fontana = ext(cetvorolist(2.1), 6, 6.8) - ext(cetvorolist(2.1).buffer(-.7), 6.4, 9) + bk(-6.4, -5.0, 30.9, 32.3, 6, 7.6) + bk(-6.1, -5.3, 31.2, 32.0, 7.5, 8.2)
def kamion(FL):
    rr = lambda x0, x1, w, r, a, b: ext(R(x0, x1, -w/2, w/2).buffer(-r).buffer(r, 12), FL+a, FL+b)
    s = rr(-2.8, 3.1, 2.1, .2, 0, .8) + rr(-2.95, -1.4, 2.3, .45, 0, 1.2) + rr(-2.0, -.35, 2.5, .12, 0, 1.4) + \
        Mf.hull_points(np.array([(x, y, FL+1.4) for x in (-2.0, -.35) for y in (-1.25, 1.25)] + [(x, y, FL+2.4) for x in (-1.45, -.4) for y in (-1.08, 1.08)], float)) + \
        rr(.05, 3.3, 2.9, .1, .4, 1.6) - bk(.55, 2.8, -.95, .95, FL+.8, FL+9)
    t = U([Mf.cylinder(2.7, .5, .5, 32, True).rotate((90, 0, 0)).translate((x, 0, FL+.35)) for x in (-1.9, 2.1)])
    return (s + t).trim_by_plane((0, 0, 1), FL)
auto = kamion(5.4).rotate((0, 0, 180)).translate((32.25, -33.4, 0))
n = n + kamion(5.4).rotate((0, 0, -7)).translate((46.2, 25.9, 0))                          # kamion kod CT spawna (bež)
CT = mreza(presek(Polygon([(39.4,24.3),(45.9,24.3),(45.9,18),(45.1,12.6),(43.6,8.9),(39.4,8.9)]), 5.4), 5.4)

boje = {2: ('Slovo A (crvena)', slA, 2), 3: ('Slovo B (crvena)', slB, 2), 4: ('T spawn mrezica (crvena)', T, 2), 5: ('CT spawn mrezica (plava)', CT, 3),
        6: ('Sanduci na A i B sajtu (braon)', braon, 4), 7: ('Fontana na B (plava)', fontana, 3), 8: ('Krovovi (crvena)', crveno, 2), 9: ('Kamionet na A sajtu (plava)', auto, 3)}
sve = U([b[1] for b in boje.values()]); n = n - sve
d_ = n.decompose(); print('bez delova', len(d_), [round(x.volume(), 2) for x in d_][:8]); n = U([x for x in d_ if x.volume() > .5])
boje[1] = ('Inferno mapa (bez)', n, 1)
print('bez', n.status(), round(n.volume()/1000, 1), 'cm3', n.num_tri(), 'trouglova', [round(v, 2) for v in n.bounding_box()])

# ================= 3MF =================
def xml(m):
    g = m.to_mesh(); V = np.asarray(g.vert_properties)[:, :3]; f = np.asarray(g.tri_verts)
    return '\n   <mesh>\n    <vertices>\n' + '\n'.join('     <vertex x="%.4f" y="%.4f" z="%.4f"/>' % tuple(v) for v in V) + '\n    </vertices>\n    <triangles>\n' + \
           '\n'.join('     <triangle v1="%d" v2="%d" v3="%d"/>' % tuple(t) for t in f) + '\n    </triangles>\n   </mesh>\n  '
ids, AID = sorted(boje), 20
D = {i.filename: z.read(i.filename) for i in z.infolist()}
D['3D/Objects/object_1.model'] = (model[:model.index('<object ')].rstrip() + '\n' + ''.join(f'  <object id="{i}" p:UUID="{uuid.uuid4()}" type="model">{xml(boje[i][1])}</object>\n' for i in ids) + ' </resources>\n <build/>\n</model>\n').encode()
t = D['3D/3dmodel.model'].decode().replace('<object id="8"', f'<object id="{AID}"').replace('<item objectid="8"', f'<item objectid="{AID}"')
t = re.sub(r'<components>.*?</components>', lambda m: '<components>\n' + ''.join(f'    <component p:path="/3D/Objects/object_1.model" objectid="{i}" p:UUID="{uuid.uuid4()}" transform="1 0 0 0 1 0 0 0 1 0 0 0"/>\n' for i in ids) + '   </components>', t, flags=re.S)
t = re.sub(r' <metadata name="Designer">.*?</metadata>', ' <metadata name="Designer">Bumbaru (raspored po modelu: SiiGee, MakerWorld, BY-NC-SA)</metadata>', t)
D['3D/3dmodel.model'] = t.encode()
s = D['Metadata/model_settings.config'].decode()
s = s.replace('<object id="8">', f'<object id="{AID}">').replace('key="object_id" value="8"', f'key="object_id" value="{AID}"').replace('object_id="8"', f'object_id="{AID}"')
a, b = s.index('    <part '), s.rindex('</part>')+len('</part>\n')
s = s[:a] + ''.join(f'''    <part id="{i}" subtype="normal_part">
      <metadata key="name" value="{boje[i][0]}"/>
      <metadata key="matrix" value="1 0 0 0 0 1 0 0 0 0 1 0 0 0 0 1"/>
      <metadata key="source_file" value="inferno.3mf"/>
      <metadata key="source_object_id" value="0"/>
      <metadata key="source_volume_id" value="{i-1}"/>
      <metadata key="extruder" value="{boje[i][2]}"/>
      <mesh_stat face_count="{boje[i][1].num_tri()}" edges_fixed="0" degenerate_facets="0" facets_removed="0" facets_reversed="0" backwards_edges="0"/>
    </part>
''' for i in ids) + s[b:]
s = re.sub(r'<metadata face_count="\d+"/>', f'<metadata face_count="{sum(boje[i][1].num_tri() for i in ids)}"/>', s)
D['Metadata/model_settings.config'] = s.encode()
if len(sys.argv) > 3: D['Metadata/plate_1.png'] = open(sys.argv[3], 'rb').read()
with zipfile.ZipFile(OUT, 'w', zipfile.ZIP_DEFLATED) as o:
    for k, v in D.items(): o.writestr(k, v)
