"""Nove pahulje za motiv „kapa”: otvoreni kraci iste širine, bez zatvorenih rupica; grlo i lišće puni."""
import re,sys,math
from shapely.geometry import Polygon,LineString,Point,box
from shapely.ops import unary_union
from shapely import affinity
U=208/80                                            # jedinica crteža po mm (ukras 80 mm)
def ucitaj(svg):
    s=open(svg).read();i=s.index('<g id="orn-kapa"');j=s.index('<g id="orn-pahulja"');g=s[i:j];d=re.search(r' d="([^"]*)"',g).group(1)
    P=Polygon()
    for p in re.findall(r'M[^M]*',d):
        n=[float(x) for x in re.findall(r'-?[\d.]+',p)];P=P.symmetric_difference(Polygon(list(zip(n[::2],n[1::2]))).buffer(0))
    return s,i,j,g,d,P
def zvezda(cx,cy,r,rot,w,grane,medju=0,wg=None):
    """6 krakova dužine r (mm), grane=[(udaljenost, dužina)] pod 60°, medju = dužina kratkih krakova između"""
    wg=wg or w; G=[];cap=dict(cap_style=1,resolution=6)
    for k in range(6):
        a=math.radians(rot+60*k);f=lambda q,b:(cx+U*(q*math.cos(a)+0*b),cy+U*(q*math.sin(a)))
        G.append(LineString([(cx,cy),f(r-w/2,0)]).buffer(w*U/2-.5,**cap))
        for q,l in grane:
            x,y=f(q,0)
            for z in (1,-1):
                b=a+z*math.radians(60);G.append(LineString([(x,y),(x+U*l*math.cos(b),y+U*l*math.sin(b))]).buffer(wg*U/2-.5,**cap))
        if medju:
            b=a+math.radians(30);G.append(LineString([(cx,cy),(cx+U*medju*math.cos(b),cy+U*medju*math.sin(b))]).buffer(wg*U/2-.5,**cap))
    return unary_union(G)
def napravi(svg,out,par):
    s,i,j,g,d,B=ucitaj(svg); C=Point(120,182); ri=96
    # unutrašnja ivica obruča: r 96, pa se blago vrati na staru (~94,8) do visine imena, da nema stepenika
    T=[]
    for k in range(361):
        t=math.radians(180+k*.5) if k<=360 else 0; y=182+96*math.sin(t); r=ri-1.6*min(1,max(0,(y-128)/44)); T.append((120+r*math.cos(t),182+r*math.sin(t)))
    gore=Polygon(T).intersection(box(0,60,240,174))
    B=B.difference(gore)                             # stare pahulje napolje
    kapa=Polygon([(52.5,90),(20,130),(0,130),(0,60),(60,60)]).intersection(C.buffer(ri+1,128)); B=B.union(kapa)
    B=unary_union([Polygon(p.exterior,[h for h in p.interiors if Polygon(h).area/U/U>5.4]) for p in getattr(B,'geoms',[B])])  # prorezi grla i žilice lista
    prsten=C.buffer(ri+2,128)
    for z in par: B=B.union(zvezda(*z).intersection(prsten))
    B=B.buffer(.02).buffer(-.02); L=[B] if B.geom_type=='Polygon' else sorted(B.geoms,key=lambda p:-p.area)
    print('delova',len(L),[round(p.area/U/U,1) for p in L[:4]])
    q=''.join('M'+'L'.join('%.2f %.2f'%c for c in r.coords[:-1])+'Z' for p in L for r in [p.exterior,*p.interiors])
    g2=g.replace(d,q); open(out,'w').write(s[:i]+g2+s[j:]); return B
D='/home/claude/bumbaru/wordpress/plugins/bumbaru-3d/data/ornament-defs.svg'
def raspored(w=1.88,wg=.94):
    """(cx, cy u jedinicama crteža; r mm; ugao; širina glavnog kraka; grančice; …; širina grančice)"""
    return [(60.5,112.5,9.6,9,w,[(4.7,2.2),(7.3,2.0)],0,wg),      # leva: dva kraka u kapu
            (126,112,11.9,0,w,[(5.0,2.7),(8.4,2.5)],0,wg),        # srednja: dva gornja kraka u obruču
            (180.5,134.5,9.1,-8.2,w,[(5.2,2.5)],0,wg)]            # desna: dva kraka u obruču
if __name__=='__main__': napravi(D,sys.argv[1],raspored(*map(float,sys.argv[2:])))
