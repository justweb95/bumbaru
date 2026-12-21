import zipfile,re,glob,os,sys
from collections import Counter
def ucitaj(f):
    x=zipfile.ZipFile(f).read('3D/3dmodel.model').decode();o=[]
    for m in re.finditer(r'<object id="(\d+)" type="model" name="([^"]*)"[^>]*pindex="(\d)"[^>]*>(.*?)</object>',x,re.S):
        v=re.findall(r'<vertex x="([^"]+)" y="([^"]+)" z="([^"]+)"',m[4]);t=re.findall(r'<triangle v1="(\d+)" v2="(\d+)" v3="(\d+)"',m[4])
        o.append((m[2],m[3],v,t))
    return x,o
E={0:0,4:3,4.6:3.6,5.5:4.5};bad=0
for f in sorted(glob.glob('/home/claude/out/stare/*.3mf')):
    xa,a=ucitaj(f);xb,b=ucitaj(f.replace('stare','nove'));ok=len(a)==len(b)
    for p,q in zip(a,b):
        ok&=p[0]==q[0] and p[1]==q[1] and p[3]==q[3] and len(p[2])==len(q[2])
        ok&=all(u[:2]==w[:2] and abs(E[float(u[2])]-float(w[2]))<1e-9 for u,w in zip(p[2],q[2]))
        e=Counter()
        for t in q[3]:
            for i in range(3): e[(t[i],t[(i+1)%3])]+=1
        ok&=all(e[(k[1],k[0])]==n for k,n in e.items())
    ta=re.sub(r'<mesh>.*?</mesh>','',xa,flags=re.S);tb=re.sub(r'<mesh>.*?</mesh>','',xb,flags=re.S);ok&=ta==tb
    za=max(float(v[2]) for p in a for v in p[2]);zb=max(float(v[2]) for p in b for v in p[2])
    bad+=not ok
    if '-sr' in f: print(os.path.basename(f),len(a),'delova',za,'->',zb,'OK' if ok else 'GRESKA')
print('gresaka',bad)
