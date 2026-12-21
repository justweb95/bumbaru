import glob,os,zipfile,shutil
from PIL import Image
O='isporuka/MotoGP 2027/';J=O+'06 Jerez/';V='isp3/MotoGP Jerez v3/'
os.makedirs(J+'Podloga A4',exist_ok=True);os.makedirs(J+'Za stampu 3MF',exist_ok=True)
for f in glob.glob(V+'Podloga A4/*'):shutil.copy(f,J+'Podloga A4/')
for f in glob.glob('out3/jerez-*.3mf'):shutil.copy(f,J+'Za stampu 3MF/')
shutil.copy(V+'jerez-pregled-u-ramu.png',J+'jerez-pregled.png')
os.makedirs('paket',exist_ok=True);P=sorted(glob.glob(O+'*/'));print(len(P))
def zp(n,sel,extra=()):
    with zipfile.ZipFile('paket/'+n,'w',zipfile.ZIP_DEFLATED) as z:
        for f in sorted(glob.glob(O+'**/*',recursive=True)):
            if os.path.isfile(f) and sel(f):z.write(f,f[len('isporuka/'):])
        for f in extra:z.write(f,'MotoGP 2027/'+os.path.basename(f))
    print(n,len(zipfile.ZipFile('paket/'+n).namelist()),os.path.getsize('paket/'+n)>>20,'MB')
zp('MotoGP-2027-stampa-3MF.zip',lambda f:f.endswith('.3mf'),['out3/proba-zleba.3mf'])
zp('MotoGP-2027-podloge-PDF.zip',lambda f:f.endswith('.pdf'))
for j in('sr','en'):zp('MotoGP-2027-podloge-PNG-%s.zip'%j,lambda f:f.endswith('-%s.png'%j))
im=[Image.open(glob.glob(p+'*pregled.png')[0]).convert('RGB').resize((540,719)) for p in P];C=Image.new('RGB',(2700,719*4))
for i,x in enumerate(im):C.paste(x,(i%5*540,i//5*719))
C.save('paket/MotoGP-2027-pregled.jpg',quality=90)
shutil.copy('isporuka/distancer 5mm.3mf','paket/distancer 5mm.3mf')
