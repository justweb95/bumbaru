"""Isti crtež motiva „kapa”: tanki kraci pahulja i grla dobiju ravnomernu debljinu (dve linije štampača) oko svoje ose.
Delovi širi od PRAG ostaju kakvi jesu. Radi u mm gotovog ukrasa (80 mm), pa vraća u jedinice SVG-a."""
import sys,numpy as np,cv2
from skimage.morphology import skeletonize
from scipy import ndimage as nd
import pahulje as P
from shapely.geometry import Polygon,Point,box
from shapely.ops import unary_union
U=P.U; K=50                                          # px/mm
def ujednaci(svg,out,w=.94,prag=1.5,amin=.8,dtmin=.25,wl=0,pl=2.3,dg=.25,xl=98):
    s,i,j,g,dd,B=P.ucitaj(svg); F=B.buffer(.5,join_style=1,resolution=8)     # gotov oblik (sajt dodaje .5)
    zona=unary_union([Point(120,182).buffer(97.2,128).intersection(box(0,60,240,172))])
    z=box(5,55,235,180); X0,Y0=5,55; k=K/U; W,H=int(230*k),int(125*k)
    def rast(G):
        m=np.zeros((H,W),np.uint8)
        for p in getattr(G,'geoms',[G]):
            if p.is_empty or p.geom_type!='Polygon': continue
            f=lambda r:np.round((np.array(r.coords)-[X0,Y0])*k*16).astype(np.int32)
            t=np.zeros_like(m); cv2.fillPoly(t,[f(p.exterior)],1,shift=4)
            for h in p.interiors: cv2.fillPoly(t,[f(h)],0,shift=4)
            m|=t
        return m
    m=rast(F); dt=cv2.distanceTransform(m,cv2.DIST_L2,5)/K; t=w/2
    R0=prag/2; jez,n=nd.label(dt>R0); ar=nd.sum(np.ones_like(dt),jez,range(1,n+1))/K/K; ob=nd.maximum(dt,jez,range(1,n+1))
    big=[a+1 for a in range(n) if ar[a]>amin]; print('sirokih delova',n,'zadržano',len(big),sorted([(round(float(ar[a]),2),round(float(ob[a])*2,2)) for a in range(n)])[-26:])
    r=lambda q,t:(cv2.distanceTransform((~q).astype(np.uint8),cv2.DIST_L2,5)/K<=t)
    veliko=r(np.isin(jez,big),R0)&(m>0)                # široki delovi ostaju 1:1
    sk=skeletonize(m>0)&(dt>dtmin); XL=int((xl-X0)*k); levo=np.zeros_like(m,bool); levo[:,:XL]=True
    # leva pahulja: kraci su dvostruko širi, pa dobiju tačno četiri linije
    j2,n2=nd.label(dt>pl/2); a2=nd.sum(np.ones_like(dt),j2,range(1,n2+1))/K/K; v2=r(np.isin(j2,[a+1 for a in range(n2) if a2[a]>3]),pl/2)&(m>0)
    tanko=r(sk&~levo,t)|r(sk&levo&(dt<=.62),t)|r(sk&levo&(dt>.62),wl/2)
    N=np.where(levo,m>0,tanko|veliko).astype(np.uint8) if wl==0 else (tanko|(veliko&~levo)|(v2&levo)).astype(np.uint8)   # wl=0: leva pahulja 1:1
    N=cv2.GaussianBlur(N*255,(0,0),K*.03)              # bez stepenika piksela
    N=(N>127).astype(np.uint8)
    cs,h=cv2.findContours(N,cv2.RETR_CCOMP,cv2.CHAIN_APPROX_NONE); G=Polygon()
    for c in cs:
        if len(c)<20: continue
        a=(c[:,0,:]+.5)/k+[X0,Y0]; a=np.stack([nd.gaussian_filter1d(a[:,q],3,mode='wrap') for q in (0,1)],1)
        G=G.symmetric_difference(Polygon(a).buffer(0))
    G=G.simplify(.05); R=unary_union([F.difference(zona),G.intersection(zona.buffer(.05))])
    for p in getattr(B,'geoms',[B]):                   # prorezi na grlu: pregrade između njih tačno dve linije
        for h in p.interiors:
            q=Polygon(h)
            if q.area/U/U<3 and q.centroid.y<82: R=R.difference(q.minimum_rotated_rectangle.buffer(-.5).buffer(dg*U,resolution=8))
    S=R.buffer(-.5,join_style=1,resolution=8).buffer(.02).buffer(-.02)
    L=[p for p in sorted(getattr(S,'geoms',[S]),key=lambda p:-p.area) if p.area>2]; print('delova',len(L))
    q=''.join('M'+'L'.join('%.2f %.2f'%c for c in r_.coords[:-1])+'Z' for p in L for r_ in [p.exterior,*[h for h in p.interiors if Polygon(h).area>.6]])
    open(out,'w').write(s[:i]+g.replace(dd,q)+s[j:]); return F,R
if __name__=='__main__':
    import subprocess
    from lin import L
    for w,prag in ((.94,1.5),(.94,1.8),(.94,3)):
        ujednaci('v294.svg','u.svg',w,prag); subprocess.run(['node','stl.js','u.svg','Jovan','u.stl'],check=True); print(w,prag)
        for g in ('arachne','classic'):
            for ef in (0,.1): print('  ',g,ef,L('u.stl',g,.42,.5,ef)[0])
