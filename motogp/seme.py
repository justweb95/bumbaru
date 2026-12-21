# zvanicna sema (motogp.com) -> polozaj krivina, cilja i sektora na pravoj osi
import cv2,glob,pickle,math,sys,numpy as np,networkx as nx,sknw
from skimage.morphology import skeletonize
from scipy.ndimage import gaussian_filter1d
from ose import rs,C
P=lambda s:[tuple(map(int,q.split(','))) for q in s.split()]
S={'buriram':('nr4jnz','78,440 492,214 146,376 443,359','115,208 458,195 665,220 190,274 105,437 218,443 227,320 431,300 452,436 361,419 301,461 55,523'),
'goiania':('nzurh2','417,430 289,262 175,388 517,321','63,432 60,328 212,235 363,306 232,325 116,359 149,406 208,355 330,362 373,343 411,323 419,264 661,370 619,445'),
'austin':('m0nwfu','100,381 420,301 541,209 268,332','281,513 272,438 332,397 347,370 370,357 390,316 444,329 483,302 504,316 580,298 660,175 263,239 336,318 289,344 243,261 247,337 271,379 203,393 153,294 48,351'),
'le-mans':('yrx7ig','549,530 135,352 208,263 543,370','300,524 233,490 203,385 161,425 108,349 55,236 245,368 81,114 395,370 425,315 595,395 571,454 662,491 649,547'),
'barcelona':('i90fq7','513,420 114,361 234,384 530,348','131,436 105,393 43,304 282,255 162,332 191,396 269,365 311,351 355,240 602,382 577,299 511,278 658,288 651,421'),
'mugello':('t652ca','363,333 405,474 124,283 366,287','663,466 563,503 516,548 363,469 313,485 182,388 171,323 55,262 89,140 277,158 289,207 478,291 356,263 317,259 134,198'),
'brno':('9rcgn1','239,479 310,250 422,292 555,357','72,456 135,400 270,333 247,284 402,176 391,231 346,285 471,304 459,227 635,363 501,342 520,418 355,432 351,480'),
'assen':('bym4va','448,188 556,214 337,508 118,468','592,71 658,125 619,250 574,211 604,125 442,387 369,430 342,535 159,538 121,617 45,555 121,438 236,395 282,389 331,364 354,238 404,259 391,206'),
'sachsenring':('e8qzx7','210,327 497,469 518,562 365,243','544,357 479,392 478,512 437,473 431,378 371,381 394,581 625,557 657,381 598,297 462,285 183,88 63,341'),
'silverstone':('7k3mq8','460,421 299,132 68,209 317,100','330,332 334,258 335,184 378,151 277,117 148,309 205,370 72,338 54,118 239,79 276,66 336,75 383,67 418,110 621,291 554,391 549,433 492,459'),
'aragon':('qf5gyp','563,404 222,274 95,302 264,425','447,298 394,344 329,325 308,232 237,192 206,256 169,292 153,200 187,164 66,141 100,247 136,378 193,355 241,388 277,405 611,551 642,443'),
'misano':('cx7ack','400,360 122,330 308,228 595,501','270,423 231,390 160,423 45,297 114,281 121,356 284,319 438,286 277,239 225,166 566,257 656,379 659,479 550,517 592,417 541,325'),
'spielberg':('dpr7wb','511,457 144,254 406,235 457,310','322,531 157,327 204,281 43,162 454,187 382,267 249,265 296,349 375,337 626,295 665,397'),
'motegi':('9x3pqi','226,614 317,442 260,322 533,97','50,623 42,545 394,491 370,450 63,480 118,314 308,297 351,216 508,279 497,20 645,525 508,542 440,547 470,616'),
'mandalika':('z60b9b','272,144 530,350 162,638 280,363','599,135 568,287 519,240 520,296 574,383 550,503 443,578 385,573 319,612 109,655 143,484 235,463 262,330 192,290 126,133 212,35 208,126'),
'sepang':('dd0toj','385,281 116,126 587,225 151,420','43,271 140,260 78,170 370,22 430,183 522,146 663,305 627,368 357,370 441,404 385,526 254,427 180,456 88,358 584,293'),
'lusail':('vkven8','464,472 69,164 283,79 578,64','86,460 177,359 101,307 41,107 149,76 189,175 253,20 314,106 358,161 340,247 406,217 489,59 609,50 659,150 572,273 673,461'),
'portimao':('8dyjrq','428,272 138,181 264,104 475,127','92,291 54,197 125,112 129,206 364,183 317,167 224,143 160,86 341,92 424,20 488,22 460,145 589,198 537,50 655,258'),
'valensija':('nsdj4i','293,263 563,108 381,43 389,157','609,266 644,33 542,103 546,191 488,187 551,42 341,24 230,108 339,111 386,69 441,105 301,169 143,134 50,268')}
def putanja(k):
    im=cv2.imread(glob.glob('/tmp/claude-tool-results/*/*%s*'%S[k][0])[0]).astype(int);g=im.mean(2);m=(np.ptp(im,axis=2)<14)&(g>128);m[:27]=0
    b=cv2.morphologyEx(m.astype(np.uint8),cv2.MORPH_CLOSE,np.ones((5,5),np.uint8))
    # ceo krug moze biti samopetlja / dva cvora: rezerva preko kontura
    n,l,st,_=cv2.connectedComponentsWithStats(b);i=1+np.argmax(st[1:,2]*st[1:,3]);M=(l==i).astype(np.uint8);c,h=cv2.findContours(M,cv2.RETR_CCOMP,cv2.CHAIN_APPROX_NONE)
    hol=max((x for x,y in zip(c,h[0]) if y[3]>=0),key=cv2.contourArea)
    F=np.zeros_like(M);cv2.drawContours(F,[hol],-1,1,-1);F=cv2.resize(F,None,fx=4,fy=4,interpolation=cv2.INTER_NEAREST);F=(cv2.GaussianBlur(F.astype(np.float32),(0,0),5)>.5).astype(np.uint8)
    F=(cv2.distanceTransform(1-F,cv2.DIST_L2,5)<=12.5).astype(np.uint8);c,_=cv2.findContours(F,cv2.RETR_EXTERNAL,cv2.CHAIN_APPROX_NONE);q=max(c,key=cv2.contourArea)[:,0].astype(float)/4
    q=np.c_[gaussian_filter1d(q[:,0],14,mode='wrap'),gaussian_filter1d(q[:,1],14,mode='wrap')];return rs(q,1)[0]
N=500
def ugao(p):
    q,_=rs(p,1) if False else (p,0);s=np.r_[0,np.cumsum(np.hypot(*(np.roll(p,-1,0)-p).T))];t=np.linspace(0,s[-1],N,endpoint=False);w=np.vstack([p,p[:1]]);z=np.c_[np.interp(t,s,w[:,0]),np.interp(t,s,w[:,1])];e=np.roll(z,-1,0)-z;th=np.unwrap(np.arctan2(e[:,1],e[:,0]));return z,th
def krug(th):return round((th[-1]-th[0])/(2*np.pi))*2*np.pi
def dtw(a,b,B):
    n=len(a);D=np.full((n+1,n+1),1e18);D[0,0]=0;T=np.zeros((n+1,n+1),np.int8)
    c=np.abs(a[:,None]-b[None]);pen=.03
    for i in range(1,n+1):
        for j in range(max(1,i-B),min(n,i+B)+1):
            o=(D[i-1,j-1],D[i-1,j]+pen,D[i,j-1]+pen);m=min(range(3),key=o.__getitem__);D[i,j]=o[m]+c[i-1,j-1];T[i,j]=m
    i=j=n;pt=[]
    while i>0 and j>0:
        pt.append((i-1,j-1));m=T[i,j]
        if m==0:i-=1;j-=1
        elif m==1:i-=1
        else:j-=1
    return D[n,n],pt[::-1]
def poklopi(k,A):
    W=putanja(k);best=[];zr,tr=ugao(A)
    for sm in(1,-1):
        zs,ts=ugao(W[::sm]);ws=krug(ts)
        t2=np.r_[ts,ts+ (ts[-1]-ts[0]+((ts[0]-ts[-1]+np.pi)%(2*np.pi)-np.pi))]
        if abs(krug(tr)-ws)>1:continue
        for sh in range(0,N,4):
            v=t2[sh:sh+N];d=v-tr;d-=np.median(d);best.append((np.abs(d).mean(),sm,sh))
    best.sort();out=None
    for _,sm,sh in best[:3]:
        zs,ts=ugao(W[::sm]);t2=np.r_[ts,ts+(ts[-1]-ts[0]+((ts[0]-ts[-1]+np.pi)%(2*np.pi)-np.pi))];v=t2[sh:sh+N];v=v-np.median(v-tr);c,pt=dtw(v,tr,75)
        if out is None or c<out[0]:out=(c,np.roll(zs,-sh,0),pt,sm)
    return out,W
if __name__=='__main__':
    R=pickle.load(open('ose.pkl','rb'));Q={}
    import matplotlib;matplotlib.use('Agg');import matplotlib.pyplot as plt
    fig,ax=plt.subplots(4,5,figsize=(26,21),dpi=62)
    for a,k in zip(ax.flat,C):
        A=R[k];(c,zs,pt,sm),W=poklopi(k,A);pt=np.array(pt);zr,_=ugao(A)
        u=np.array([pt[pt[:,0]==i,1].mean() for i in range(N)]) # sema i -> osa (0..N)
        fl,i1,i2,i3=[int(np.argmin(np.hypot(*(zs-np.array(q)).T))) for q in P(S[k][1])];T=P(S[k][2])
        red=lambda i:(i-fl)%N
        # krivine: rastuci redosled od cilja, blizu natpisa i na vrhu zakrivljenosti
        z2=np.roll(zs,-fl,0);th=np.unwrap(np.arctan2(*(np.roll(z2,-1,0)-z2).T[::-1]));kv=np.abs(gaussian_filter1d(np.gradient(th),3));kv/=np.percentile(kv,95);n=len(T);D=np.full((n,N),1e9);B=np.zeros((n,N),int)
        for j,q in enumerate(T):
            d=np.hypot(*(z2-np.array(q)).T);co=np.where(d<62,(np.maximum(d-19,0)/9)**1.3-1.3*np.minimum(kv,1.2),1e6)
            if j==0:D[0]=co
            else:
                m=np.minimum.accumulate(D[j-1]);am=np.maximum.accumulate(np.where(D[j-1]==m,np.arange(N),0));D[j,4:]=co[4:]+m[:-4];B[j,4:]=am[:-4]
        i=int(np.argmin(D[-1]));sT=[i]
        for j in range(n-1,0,-1):i=B[j,i];sT.append(i)
        sT=sT[::-1];f=lambda i:u[(i+fl)%N]/N # deo kruga na osi
        L=len(A);idx=lambda x:int(round(x*L))%L
        FL=idx(f(0));kr=[(idx(f(i))-FL)%L for i in sT];gr=[(idx(u[q]/N)-FL)%L for q in(i1,i2,i3)]
        smer=1 # osa ide u smeru A; sm kaze da li je sema citana unazad
        Q[k]=dict(FL=FL,kr=kr,gr=gr,sm=sm,c=c);ok=kr==sorted(kr) and gr==sorted(gr)
        print('%-12s cena %.0f smer seme %d cilj na %d (izvor 0, L %d) krivine %d %s sektori %s %s'%(k,c,sm,FL,L,n,kr,gr,'' if ok else '<<<'))
        B_=np.roll(A,-FL,0);a.plot(*np.vstack([B_,B_[:1]]).T,'k',lw=1.5)
        for g0,g1,co in zip([0]+gr,gr+[L],['r','b','gold','g']):a.plot(*B_[g0:g1+1].T,color=co,lw=3)
        for j,i in enumerate(kr):a.text(*B_[i],str(j+1),fontsize=13,fontweight='bold',bbox=dict(boxstyle='circle,pad=.12',fc='w',ec='.5',lw=.5),ha='center',va='center')
        a.plot(*B_[0],'ks',ms=9);a.plot(*A[0],'m*',ms=11);a.invert_yaxis();a.set_aspect('equal');a.set_title(k)
    pickle.dump(Q,open('seme.pkl','wb'));plt.tight_layout();plt.savefig('/tmp/seme.png')
