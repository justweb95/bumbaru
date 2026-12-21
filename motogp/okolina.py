# Okolina staze iz prikaza OpenStreetMap karte (slika) -> kategorije kao kod F1 podloga (g f Z A p w W b S M R)
import cv2,numpy as np,math,sknw
from scipy.ndimage import distance_transform_edt,gaussian_filter1d
from skimage.morphology import skeletonize,remove_small_objects
from shapely.geometry import Polygon,LineString,box,MultiPolygon
from shapely.ops import unary_union
PAL={ # klasa: boje karte (RGB)
 'put':[(255,255,255),(254,254,254)],'auto':[(232,146,162)],'staza':[(255,192,203)],'w':[(170,211,223)],
 'b':[(217,208,201)],'p':[(238,238,238)],'Z':[(224,223,223),(235,219,232),(223,201,221)],'A':[(187,187,204),(170,224,203),(136,224,190)],
 'f':[(173,209,158),(174,223,163),(200,215,171),(162,200,148),(158,214,150)],
 'g':[(205,235,176),(222,246,192),(238,240,213),(246,219,184),(200,224,198),(193,228,158)],
 '-':[(223,252,226),(242,239,233),(245,233,198)],'s':[(240,228,219),(236,226,216)]}
def klase(im):
    rgb=im[...,::-1].astype(np.int32);K=list(PAL);best=np.full(im.shape[:2],1e9);c=np.full(im.shape[:2],-1)
    med=cv2.medianBlur(im,7)[...,::-1].astype(np.int32)
    for i,k in enumerate(K):
        src=rgb if k in('put','auto','staza','w') else med
        if k in('put','staza'): # jpeg: razlivene boje, pa odnos kanala umesto tacne boje
            q=cv2.GaussianBlur(im,(0,0),.7)[...,::-1].astype(np.int32);r,g,b=q[...,0],q[...,1],q[...,2]
            m=((q.min(2)>=241)&(q.max(2)-q.min(2)<=13)) if k=='put' else ((r-g>32)&(r-g<78)&(b>=g-6)&(b-g<32)&(r>205))
            best[m]=-1;c[m]=i;continue
        for q in PAL[k]:
            d=np.abs(src-np.array(q)).max(2);t={'put':5,'auto':26,'staza':14,'w':14}.get(k,8);m=(d<t)&(d<best);best[m]=d[m];c[m]=i
    def popuni(c):
        u=c<0;_,ix=distance_transform_edt(u,return_indices=True);return c[ix[0],ix[1]]
    for i,k in enumerate(K): # sitni ostaci natpisa i ikonica
        m=c==i;mn={'put':700,'auto':500,'staza':500,'w':60,'b':90,'p':1500,'Z':1500,'A':300}.get(k,1200)
        n,l,st,_=cv2.connectedComponentsWithStats(m.astype(np.uint8),connectivity=8);bad=st[:,4]<mn;bad[0]=False;c[bad[l]]=-1
    return K,popuni(c)
def poligoni(m,T,simp,mina,glatko=2.0):
    m=cv2.GaussianBlur(m.astype(np.float32),(0,0),glatko)>.5
    cs,h=cv2.findContours(m.astype(np.uint8),cv2.RETR_CCOMP,cv2.CHAIN_APPROX_NONE);out=[]
    if h is None:return out
    for i,q in enumerate(cs):
        if h[0][i][3]>=0 or len(q)<8:continue
        hs=[];j=h[0][i][2]
        while j>=0:
            if len(cs[j])>=8:hs.append(T(cs[j][:,0].astype(float)))
            j=h[0][j][0]
        p=Polygon(T(q[:,0].astype(float)),hs).buffer(0).simplify(simp)
        for g in (p.geoms if isinstance(p,MultiPolygon) else [p]):
            if g.area>mina:out.append(g)
    return out
def linije(m,T,simp,rep):
    m=cv2.GaussianBlur(m.astype(np.float32),(0,0),1.2)>.5
    dt=distance_transform_edt(m);sk=skeletonize(m);G=sknw.build_sknw(sk.astype(np.uint16),multi=True)
    for _ in range(2):
        for a,b,k in list(G.edges(keys=True)):
            e=G[a][b][k]
            if e['weight']<max(rep,2.2*np.median(dt[e['pts'][:,0],e['pts'][:,1]])) and (G.degree(a)==1 or G.degree(b)==1):G.remove_edge(a,b,k)
    out=[]
    for a,b,k in G.edges(keys=True):
        e=G[a][b][k];p=e['pts'].astype(float);w=2*np.median(dt[e['pts'][:,0],e['pts'][:,1]])
        A,B=G.nodes[a]['o'],G.nodes[b]['o'];
        if np.hypot(*(p[0]-A))>np.hypot(*(p[-1]-A)):A,B=B,A
        p=np.vstack([A,p,B]);q=np.c_[gaussian_filter1d(p[:,0],4,mode='nearest'),gaussian_filter1d(p[:,1],4,mode='nearest')];q[0]=p[0];q[-1]=p[-1]
        out.append((w,LineString(T(q[:,::-1])).simplify(simp)))
    return out
OKV=box(-3,-3,213,300)
def dpoly(ps):
    s=''
    for p in ps:
        p=p.intersection(OKV)
        for g in getattr(p,'geoms',[p]):
            if g.geom_type!='Polygon' or g.area<.05:continue
            for r in [g.exterior,*g.interiors]:s+='M'+'L'.join('%.1f %.1f'%t for t in list(r.coords)[:-1])+'Z'
    return s
def dlin(ls):
    s=''
    for l in ls:
        l=l.intersection(OKV)
        for g in getattr(l,'geoms',[l]):
            if g.geom_type=='LineString' and g.length>.4:s+='M'+'L'.join('%.1f %.1f'%t for t in g.coords)
    return s
def mapa(im,T,ukloni,mm):
    """T: px->mm, ukloni: shapely oblast (mm) sa samom stazom i pitom, mm: mm po px"""
    K,c=klase(im);I={k:i for i,k in enumerate(K)};M={}
    put=(c==I['put']);put=cv2.morphologyEx(put.astype(np.uint8),cv2.MORPH_CLOSE,np.ones((5,5),np.uint8))>0
    # povrsine: linijske klase popuni najblizom povrsinom
    lin=np.isin(c,[I['put'],I['auto'],I['staza']]);_,ix=distance_transform_edt(lin,return_indices=True);pov=c[ix[0],ix[1]]
    for k in 'gfZApwb':
        m=pov==I[k]
        if k=='Z':m|=pov==I['s']
        if k=='w':m=cv2.morphologyEx(m.astype(np.uint8),cv2.MORPH_OPEN,cv2.getStructuringElement(cv2.MORPH_ELLIPSE,(15,15)))>0;voda=m
        d=dpoly(poligoni(m,T,.34 if k=='b' else .2,.5 if k=='b' else 1.5,1.8 if k=='b' else 4.0))
        if d:M[k]=d
    ww=(c==I['w']);ww=cv2.morphologyEx(ww.astype(np.uint8),cv2.MORPH_CLOSE,cv2.getStructuringElement(cv2.MORPH_ELLIPSE,(15,15)))>0;ww&=~(cv2.dilate(voda.astype(np.uint8),np.ones((9,9)))>0)
    M['W']=dlin([l for w,l in linije(ww,T,.08,14) if l.length>3])
    S,R,G=[],[],[]
    for w,l in linije(put,T,.06,12):
        (S if w<12.5 else R if w<19 else G).append(l)
    G+=[l for w,l in linije(c==I['auto'],T,.06,20)]
    for w,l in linije(c==I['staza'],T,.06,14):
        l=l.difference(ukloni);G+=[g for g in getattr(l,'geoms',[l]) if g.length>3]
    M['S'],M['R'],M['M']=dlin(S),dlin(R),dlin(G)
    return {k:v for k,v in M.items() if v}
