import numpy as np,cv2,math,json,sys
from scipy.ndimage import gaussian_filter1d,map_coordinates
from shapely.geometry import LineString,Point,Polygon,box,LinearRing
from shapely import affinity
sys.path.insert(0,'/home/claude/motogp');import okolina
im=cv2.imread('/tmp/m18.png');o=np.load('/tmp/m18_o.npy');O,o17=o[:2],o[2:]
do18=lambda p:(np.asarray(p,float)+o17)*2-O+.5
def rs(p,step,closed=True):
    q=np.vstack([p,p[:1]]) if closed else p;s=np.r_[0,np.cumsum(np.hypot(*np.diff(q,axis=0).T))];n=int(round(s[-1]/step));t=np.linspace(0,s[-1],n if closed else n+1,endpoint=not closed);return np.c_[np.interp(t,s,q[:,0]),np.interp(t,s,q[:,1])],s[-1]
# --- osa na z18 ---
A=do18(np.load('/tmp/osa_px.npy'));A,_=rs(A,4)
b,g,r=[im[...,i].astype(float) for i in range(3)];pink=np.clip(1-np.sqrt((r-255)**2+(g-192)**2+(b-203)**2)/45,0,1)
def uhvati(A,R,it,closed=True,s0=3,s1=1.5):
    md='wrap' if closed else 'nearest'
    for _ in range(it):
        tn=np.gradient(A,axis=0) if not closed else np.roll(A,-2,0)-np.roll(A,2,0);tn/=np.hypot(*tn.T)[:,None];n=np.c_[-tn[:,1],tn[:,0]];q=np.arange(-R,R+.1,.5)
        pt=A[:,None]+n[:,None]*q[None,:,None];v=map_coordinates(pink,[pt[...,1],pt[...,0]],order=1);v=np.where(v>.4,v,0);m=v.sum(1)
        of=np.where(m>4,(v*q).sum(1)/np.maximum(m,1e-9),np.nan);bad=np.isnan(of);i=np.arange(len(A))
        of=np.interp(i,i[~bad],of[~bad],period=len(A) if closed else None);of=gaussian_filter1d(of,s0,mode=md);A=A+n*of[:,None]*.8
        A=np.c_[gaussian_filter1d(A[:,0],s1,mode=md),gaussian_filter1d(A[:,1],s1,mode=md)];A,L=rs(A,4,closed)
    return A,L
A,L=uhvati(A,7,10)
# ulaz u krivinu 13: grananje za pit vuce osu, pa je tu prava linija
i0=np.argmin(np.hypot(*(A-do18((845,635))).T));i1=np.argmin(np.hypot(*(A-do18((905,712))).T));A[i0:i1+1]=np.linspace(A[i0],A[i1],i1-i0+1)
A=np.c_[gaussian_filter1d(A[:,0],3.5,mode='wrap'),gaussian_filter1d(A[:,1],3.5,mode='wrap')];A,L=rs(A,2)
mpp=156543.03392/2**18*math.cos(math.radians(36.7085))*1920/1568
print('duzina po karti %.0f m (zvanicno 4423 m)'%(L*mpp))
# --- raspored na A4 ---
def rot(d):a=math.radians(d);return np.array([[math.cos(a),-math.sin(a)],[math.sin(a),math.cos(a)]])
def sc(d):e=np.ptp(A@rot(d).T,axis=0);return max(e[0]/172,e[1]/196)
ug=min(np.arange(-90,90,.5),key=sc);k=1/sc(ug);R=rot(ug);c=((A@R.T).max(0)+(A@R.T).min(0))/2
T=lambda p:((np.asarray(p,float)@R.T)-c)*k+np.array([105,143.0])
print('ugao',ug,'1 mm =',mpp/k,'m')
F,Lm=rs(T(A),1);tr=cKD=None
from scipy.spatial import cKDTree
def poz(p17):q=T(do18(np.array([p17],float)))[0];return int(np.argmin(np.hypot(*(F-q).T)))
# start: 89 m pre "tanjira" iznad pravca (izmereno na satelitskom snimku, bela linija ispred startnih mesta)
u=poz((828,415));st=(u-int(round(89.3/(mpp/k))))%len(F)
F=np.roll(F,-st,0);poz_=poz
KR=[(755,205),(960,215),(890,310),(922,482),(1255,600),(800,1003),(866,780),(655,625),(545,835),(447,770),(550,545),(737,537),(945,745)]
kr=[poz(p) for p in KR];print('krivine po redu:',kr,len(F));assert kr==sorted(kr)
sl=LineString(np.vstack([F,F[:1]]))
# --- pit ---
P=do18([(850,664),(862,680),(880,700),(900,717),(915,723),(925,722),(931,713),(931,695),(923,668),(911,638),(897,606),(886,580),(857,512),(829,445),(803,388),(776,330),(758,288),(747,258),(744,238),(746,220),(753,205),(766,195),(785,191.5)])
P,_=rs(P,3,False);P=np.c_[gaussian_filter1d(P[:,0],5,mode='nearest'),gaussian_filter1d(P[:,1],5,mode='nearest')];P,_=rs(T(P),.6,False)
KT=cKDTree(F);P0=P.copy();n=len(P);t=np.arange(n)*.6;ramp=np.clip(np.minimum(t,t[-1]-t)/13,0,1);ramp=ramp*ramp*(3-2*ramp);cilj=6.8*ramp
tnF=np.roll(F,-1,0)-np.roll(F,1,0)
# glavni pravac (izlaz iz krivine 13 -> krivina 1): pit je uvek sa njegove unutrasnje strane
G_=np.vstack([F[kr[12]+18:],F[:kr[0]-10]]);tg=G_[-1]-G_[0];tg/=np.hypot(*tg);nl=np.array([tg[1],-tg[0]])
if ((P0[n//2]-G_[len(G_)//2])@nl)<0:nl=-nl
for _ in range(3000):
    x=(P-G_[0])@tg;d=(P-G_[0])@nl;osa_d=np.interp(x,(G_-G_[0])@tg,(G_-G_[0])@nl);d=d-osa_d;u_=(x>0)&(x<(G_[-1]-G_[0])@tg)
    pm=np.where(u_&(d<cilj),(cilj-d)*.2,0)[:,None]*nl
    P[1:-1]+=pm[1:-1];P[1:-1]+=.35*((P[2:]+P[:-2])/2-P[1:-1])
    P[1:-1]+=.004*(P0[1:-1]-P[1:-1])
P,_=rs(P,.5,False);P=np.c_[gaussian_filter1d(P[:,0],7,mode='nearest'),gaussian_filter1d(P[:,1],7,mode='nearest')];P,_=rs(P,1,False);print('pit rastojanje od ose',KT.query(P)[0].round(1)[::8])
pit=LineString(P)
# --- sektori ---
def napravi(granice,ime):
    g=[0]+granice+[len(F)];nS=len(g)-1;put=lambda p,z=False:'M'+'L'.join('%.1f %.1f'%tuple(q) for q in p)+('Z' if z else '')
    sec=[put(np.vstack([F,F[:1]])[g[i]:g[i+1]+1]) for i in range(nS)]
    sek=lambda i:next(j for j in range(nS) if g[j]<=i<g[j+1])+1
    zauz=[sl.buffer(2.5),pit.buffer(1.2)];turns=[];OK=box(4,38,206,249)
    tn=np.roll(F,-6,0)-np.roll(F,6,0)
    for j,i in enumerate(kr):
        a=F[(i-7)%len(F)];bq=F[(i+7)%len(F)];sp=F[i]-(a+bq)/2;sp/=np.hypot(*sp)+1e-9;best=None
        for un in range(180 if j==3 else 0,181,10): # krivina 4: broj sa druge strane, da ne stoji uz start
            for z in(1,-1):
                q=rot(z*un)@sp
                for d in(8,9.5,11.5,14):
                    w=F[i]+q*d;K=Point(w).buffer(4.5)
                    if not OK.contains(K) or sl.distance(Point(w))<7.7 or any(K.buffer(.7).intersects(x) for x in zauz[1:]):continue
                    cst=un/18+(d-8)*1.2
                    if best is None or cst<best[0]:best=(cst,w,K)
        turns.append([round(float(best[1][0]),1),round(float(best[1][1]),1),str(j+1),sek(i)]);zauz.append(best[2])
    def ploca(cilj,w,h,raz,dmax):
        best=None
        for x in np.arange(5+w/2,205-w/2,.5):
            for y in np.arange(40,247,.5):
                D=math.hypot(x-cilj[0],y-cilj[1])
                if D>dmax or (best and D>=best[0]):continue
                K=box(x-w/2,y-h/2,x+w/2,y+h/2)
                if any(K.buffer(raz).intersects(z) for z in zauz):continue
                best=(D,x,y,K)
        zauz.append(best[3]);return [round(float(best[1]),1),round(float(best[2]),1)]
    # PIT IN / OUT uz krajeve pit-lejna, pa pločice sektora uz sredinu sektora
    tags=[ploca(q,19,7,.7,60)+[t,s] for q,t,s in((P[0]+[-4,-6],'IN',nS),(P[-14]+[4,8],'OUT',1))]
    labs=[ploca(F[(g[i]+g[i+1])//2],26,8,1,80)+[i+1] for i in range(nS)]
    tf=F[2]-F[-2]
    D={'id':'jerez','serija':'motogp','map':mapa,'full':put(F,True),'sec':sec,'turns':turns,'labs':labs,
       'sf':[round(float(F[0][0]),1),round(float(F[0][1]),1),round(math.degrees(math.atan2(tf[1],tf[0])),1)],
       'pit':{'d':put(P),'tags':tags},
       'facts':{'title_sr':'JEREZ','title_en':'JEREZ','c_sr':'ŠPANIJA','c_en':'SPAIN','coord':'36.7083° N, 6.0342° W','len':4.423,'turns':13,'laps':25,'dist':110.575,'first':'1987','n':41,
        'win':[['2026','Álex Márquez'],['2025','Álex Márquez'],['2024','Francesco Bagnaia'],['2023','Francesco Bagnaia']],'lap':['1:37.081','Á. Márquez','2026'],'q':['1:35.610','F. Quartararo','2025']}}
    json.dump(D,open('/home/claude/motogp/'+ime+'.json','w'),ensure_ascii=False,separators=(',',':'));print(ime,turns,labs,tags,D['sf'],[round((g[i+1]-g[i])/len(F)*100) for i in range(nS)])
ukl=sl.buffer(1.6).union(LineString(P0).buffer(1.6))
# šikana Senna (koriste je samo automobili): natpis na karti prekida liniju, pa je iscrtana cela
sik=T(do18(np.array([(850,392),(862,381),(885,381),(912,397),(935,400),(955,387),(1000,336),(1045,303)])/2+[110,375]));sik,_=rs(sik,.8,False);sik=np.c_[gaussian_filter1d(sik[:,0],2,mode='nearest'),gaussian_filter1d(sik[:,1],2,mode='nearest')]
mapa=okolina.mapa(im,T,ukl.union(LineString(sik).buffer(3)),k)
mapa['M']+=okolina.dlin([LineString(sik).difference(sl.buffer(2.2)).simplify(.06)]);print({a:len(b) for a,b in mapa.items()})
napravi([poz((1107,527)),poz((952,904)),poz((509,824))],'jerez')
n3=len(F);napravi([n3//3,2*n3//3],'jerez-3s')
