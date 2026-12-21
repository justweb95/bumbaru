# ose staza: oblik iz otvorene baze, prilagodjen na linije iz OpenStreetMap-a (metri, y nadole)
import json,math,numpy as np,re,pickle
from scipy.spatial import cKDTree
from scipy.optimize import least_squares
from scipy.ndimage import gaussian_filter1d,median_filter
OSM=json.load(open('/mnt/user-data/uploads/Downloads/motogp-osm-2027.json'))
X='/home/claude/ext/';BG={f['properties']['id']:np.array(f['geometry']['coordinates'])[:,:2] for f in json.load(open(X+'f1-circuits/f1-circuits.geojson'))['features']}
GD='global-motorsport-circuits-json/'
C={'buriram':('gd',GD+'motogp/chang_international_circuit.json',4554),'goiania':('gd',GD+'motogp/autodromo_internacional_ayrton_senna_goiania.json',3835),
'le-mans':('gd',GD+'f1/historic/bugatti_circuit.json',4185),'assen':('gd',GD+'motogp/tt_circuit_assen.json',4542),'sachsenring':('gd',GD+'motogp/sachsenring.json',3671),
'brno':('gd',GD+'motogp/brno_circuit.json',5403),'misano':('gd',GD+'motogp/misano_world_circuit_marco_simoncelli.json',4226),'aragon':('gd',GD+'motogp/motorland_aragon.json',5077),
'motegi':('gd',GD+'motogp/mobility_resort_motegi.json',4801),'mandalika':('gd',GD+'motogp/mandalika_international_street_circuit.json',4301),'valensija':('gd',GD+'motogp/circuit_ricardo_tormo.json',4005),
'mugello':('bg','it-1914',5245),'barcelona':('bg','es-1991',4657),'sepang':('bg','my-1999',5543),'spielberg':('bg','at-1969',4348),'silverstone':('bg','gb-1948',5900),'austin':('bg','us-2012',5513),'lusail':('bg','qa-2004',5380),'portimao':('bg','pt-2008',4592)}
CEN={'buriram':[14.9583,103.0850],'goiania':[-16.7192,-49.1937],'le-mans':[47.9500,0.2090],'mugello':[43.9975,11.3719],'barcelona':[41.5700,2.2611],'assen':[52.9617,6.5233],'sachsenring':[50.7917,12.6883],'brno':[49.2045,16.4500],'misano':[43.9614,12.6836],'aragon':[41.0769,-0.2050],'motegi':[36.5328,140.2275],'sepang':[2.7608,101.7382],'mandalika':[-8.8953,116.3053],'valensija':[39.4856,-0.6283],'spielberg':[47.2197,14.7647],'silverstone':[52.0733,-1.0147],'austin':[30.1328,-97.6411],'lusail':[25.4900,51.4542],'portimao':[37.2306,-8.6267],'jerez':[36.7083,-6.0342]}
def loc(k,ll):
    la,lo=CEN[k];ll=np.asarray(ll,float).reshape(-1,2);m=111132.95-559.85*math.cos(2*math.radians(la));n=111412.84*math.cos(math.radians(la))-93.5*math.cos(3*math.radians(la))
    return np.c_[(ll[:,0]-lo)*n,-(ll[:,1]-la)*m]
def rs(p,step,closed=True):
    q=np.vstack([p,p[:1]]) if closed and np.hypot(*(p[0]-p[-1]))>1e-6 else p;d=np.hypot(*np.diff(q,axis=0).T);q=q[np.r_[True,d>1e-9]];s=np.r_[0,np.cumsum(np.hypot(*np.diff(q,axis=0).T))];n=max(4,int(round(s[-1]/step)));t=np.linspace(0,s[-1],n if closed else n+1,endpoint=not closed);return np.c_[np.interp(t,s,q[:,0]),np.interp(t,s,q[:,1])],s[-1]
sm=lambda A,s,c=True:np.c_[gaussian_filter1d(A[:,0],s,mode='wrap' if c else 'nearest'),gaussian_filter1d(A[:,1],s,mode='wrap' if c else 'nearest')]
PIT=re.compile(r'pit|box|addetti|dragstrip|แดรก|long lap|escape|bypass|shortcut',re.I)
def trke(k):
    L=[]
    for e in OSM[k]:
        if e[0]=='w' and e[2].get('highway')=='raceway' and 'kart' not in e[2].get('sport','') and 'motocross'!=e[2].get('sport',''):
            ll=np.array(e[3],float).reshape(-1,2)/1e6
            if len(ll)>1:L.append((e[2].get('name',''),loc(k,ll),e[1]))
    return L
def tacke(L):
    P=[];U=[];I=[]
    for j,(n,p,_) in enumerate(L):
        q,_l=rs(p,1,False);u=np.gradient(q,axis=0);u/=np.hypot(*u.T)[:,None]+1e-12;P.append(q);U.append(u);I+=[j]*len(q)
    return np.vstack(P),np.vstack(U),np.array(I)
def osa(k,zamena=None,iskljuci=()):
    vrsta,f,dz=C[k];L=trke(k);L1=[l for l in L if not PIT.search(l[0]) and l[2] not in iskljuci];P,U,I=tacke(L1);t=cKDTree(P)
    if vrsta=='bg':A=loc(k,BG[f]);A,_=rs(A,5);kand=[(A,0)]
    else:
        q=np.array([[p['x'],p['y']] for p in json.load(open(X+f))['points']]);kand=[(rs(q*[1,sg],5)[0],sg) for sg in(-1,1)]
    best=None
    for A,sg in kand:
        g=A.mean(0)
        if vrsta=='bg':poc=[np.array([0,1,0,0],float)]
        else: # grubo poravnanje: korelacija po uglovima (FFT), 6 m po tacki
            r=6.;o0=P.min(0)-600;sz=((P.max(0)+600-o0)/r).astype(int)+1;M=np.zeros(sz[::-1]);ij=((P-o0)/r).astype(int);M[ij[:,1],ij[:,0]]=1
            from scipy.ndimage import distance_transform_edt as edt
            W=np.exp(-(edt(M<.5)*r/14)**2/2);FW=np.fft.rfft2(W);mer=dz/rs(A,5)[1] if k!='aragon' else 1;kand2=[]
            for ug in range(-180,180,5):
                c,q=math.cos(math.radians(ug)),math.sin(math.radians(ug));B=((A-g)@np.array([[c,q],[-q,c]]))*mer;h=np.zeros(W.shape);z=np.floor(B/r).astype(int);np.add.at(h,(z[:,1]%W.shape[0],z[:,0]%W.shape[1]),1)
                cc=np.fft.irfft2(FW*np.conj(np.fft.rfft2(h)),W.shape);m=np.unravel_index(cc.argmax(),cc.shape);kand2.append((cc[m]/len(A),ug,np.array([m[1],m[0]])*r+o0-g))
            kand2.sort(key=lambda t:-t[0]);poc=[np.array([math.radians(u),mer,*d]) for _,u,d in kand2[:4]]
        for d0 in poc:
            p=d0.copy()
            T=lambda p:(A-g)@np.array([[math.cos(p[0]),math.sin(p[0])],[-math.sin(p[0]),math.cos(p[0])]])*p[1]+g+p[2:]
            for it in range(40):
                B=T(p);dd,ii=t.query(B);R=40 if it<10 else 25 if it<25 else 12;w=dd<R
                if w.sum()<20:break
                h=least_squares(lambda x:(T(x)[w]-P[ii[w]]).ravel(),p,loss='soft_l1',x_scale=[.01,.01,1,1]).x
                if np.abs(h-p).max()<1e-4 and it>26:break
                p=h
            e=np.mean(np.minimum(t.query(T(p))[0],30))
            if best is None or e<best[0]:best=(e,T(p),sg,p)
    e,A,sg,p=best;A,_=rs(A,2);o=A[0].copy()
    if zamena is not None:A=zamena(A,L)
    for it in range(10):
        R=14 if it<4 else 8;tn=np.roll(A,-2,0)-np.roll(A,2,0);tn/=np.hypot(*tn.T)[:,None];n=np.c_[-tn[:,1],tn[:,0]]
        off=np.full(len(A),np.nan);nb=t.query_ball_point(A,R)
        for i,b in enumerate(nb):
            if not b:continue
            b=np.array(b);v=P[b]-A[i];al=np.abs(v@tn[i]);ok=(al<1.5)&(np.abs(U[b]@tn[i])>.93)
            if ok.any():
                q=v[ok]@n[i];off[i]=q[np.argmin(np.abs(q))]
        bad=np.isnan(off);ix=np.arange(len(A));off=np.interp(ix,ix[~bad],off[~bad],period=len(A));off=median_filter(off,9,mode='wrap');off=gaussian_filter1d(off,2,mode='wrap')
        A=sm(A+n*off[:,None],1.5);A,Lm=rs(A,2)
    A=sm(A,2.2);A,Lm=rs(A,2)
    i0=int(np.argmin(np.hypot(*(A-o).T)));A=np.roll(A,-i0,0)
    return A,Lm,e,sg,p,L,bad.mean()
ZAM={'aragon':871207238,'spielberg':1077423714} # Variante FIM / Moto GP chicane
def osaM(k):
    if k not in ZAM:return osa(k)
    def z(A,L):
        q=next(p for n,p,i in L if i==ZAM[k]);a=np.argmin(np.hypot(*(A-q[0]).T));b=np.argmin(np.hypot(*(A-q[-1]).T));q,_=rs(q,2,False)
        if (b-a)%len(A)>len(A)/2:a,b,q=b,a,q[::-1]
        B=np.roll(A,-b,0)[:(a-b)%len(A)+1];return rs(np.vstack([B,q]),2)[0]
    return osa(k,z)
if __name__=='__main__':
    import matplotlib;matplotlib.use('Agg');import matplotlib.pyplot as plt
    fig,ax=plt.subplots(4,5,figsize=(25,20),dpi=62);R={}
    for a,k in zip(ax.flat,C):
        A,Lm,e,sg,p,L,b=osaM(k);R[k]=A;print('%-12s duzina %.0f zvanicno %d (%+.2f%%) prosek %.1f m, y %s, rot %.2f, razm %.4f, bez linije %.0f%%'%(k,Lm,C[k][2],(Lm/C[k][2]-1)*100,e,sg,math.degrees(p[0]),p[1],b*100))
        for n,q,_ in L:a.plot(*q.T,color='tab:orange' if PIT.search(n) else '#999',lw=3.5)
        a.plot(*np.vstack([A,A[:1]]).T,'b',lw=1);a.plot(*A[0],'go',ms=9);a.plot(*A[60],'g>',ms=7);a.invert_yaxis();a.set_aspect('equal');a.set_title('%s %.0f/%d'%(k,Lm,C[k][2]));a.set_xlim(A[:,0].min()-150,A[:,0].max()+150);a.set_ylim(A[:,1].max()+150,A[:,1].min()-150)
    plt.tight_layout();plt.savefig('/tmp/ose.png');pickle.dump(R,open('/home/claude/motogp/ose.pkl','wb'))
