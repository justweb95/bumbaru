# render podloge/pregleda: render.py <json> <izlaz.png> <podloga> <jezik> <ram|stampa|cisto> [skala]
import sys,json,base64,re,asyncio
from playwright.sync_api import sync_playwright
P='/home/claude/repo/wordpress/plugins/bumbaru-3d/assets/'
def render(jobs,js=P+'staze.js'):
    css=open(P+'fonts/csmapa.css').read()
    import os
    def emb(m):
        f=m.group(1).strip('"\'');f=os.path.normpath(P+'fonts/'+f.split('?')[0]);return 'url(data:font/woff2;base64,'+base64.b64encode(open(f,'rb').read()).decode()+')'
    css=re.sub(r'url\(([^)]+)\)',emb,css)
    with sync_playwright() as p:
        b=p.chromium.launch();
        for D,out,st,o,sc in jobs:
            w,h=(250,333) if o.get('ram') else (210,297)
            pg=b.new_page(viewport={'width':int(w*4),'height':int(h*4)},device_scale_factor=sc)
            pg.set_content('<style>'+css+'body{margin:0;background:#e9e6e1}svg{display:block;width:%dpx;height:%dpx}</style><div id=a></div>'%(w*4,h*4))
            pg.add_script_tag(path=js)
            pg.evaluate('''async([D,st,o])=>{await Promise.all([document.fonts.load('800 10px Montserrat'),document.fonts.load('600 10px Geologica'),document.fonts.load('400 10px Geologica')]);const a=document.getElementById('a');a.innerHTML=BumbaruStaze.svg(st,D,o);BumbaruStaze.poravnaj(a);await document.fonts.ready;}''',[D,st,o])
            if out.endswith('.pdf'): 
                pg.add_style_tag(content='@page{size:210mm 297mm;margin:0}svg{width:210mm!important;height:297mm!important}');pg.pdf(path=out,width='210mm',height='297mm',print_background=True,page_ranges='1')
            else: pg.screenshot(path=out)
            pg.close()
        b.close()
if __name__=='__main__':
    D=json.load(open(sys.argv[1]));m=sys.argv[5];o={'ram':{'ram':True},'stampa':{'stampa':True,'oznake':True},'cisto':{'stampa':True,'oznake':False}}[m]
    render([(D,sys.argv[2],{'podloga':sys.argv[3],'jezik':sys.argv[4]},o,float(sys.argv[6]) if len(sys.argv)>6 else 1)])
