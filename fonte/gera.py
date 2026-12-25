# python3 fonte/gera.py  → escreve site/projetos/<slug>/index.html
import os,json,hashlib,html,re
from PIL import Image
from casos import CASOS
R=os.path.dirname(os.path.dirname(os.path.abspath(__file__)));P=R+'/site/projetos';U='https://cassiusfraga.com/projetos/'
v=lambda f:hashlib.sha256(open(P+'/'+f,'rb').read()).hexdigest()[:8]
def L(t,tag='span',c=''):
    c=(' '+c) if c else ''
    if t[0]==t[1]: return f'<{tag}{" class="+chr(34)+c.strip()+chr(34) if c else ""}>{t[0]}</{tag}>'
    return f'<{tag} class="pt{c}" lang="pt-BR">{t[0]}</{tag}><{tag} class="en{c}" lang="en">{t[1]}</{tag}>'
e=lambda s:html.escape(re.sub('<[^>]+>','',s),quote=True)
def prosa(ps): return ''.join('<ul>'+''.join(f'<li>{i}</li>' for i in p)+'</ul>' if isinstance(p,list) else f'<p>{p}</p>' for p in ps)
def fig(slug,f):
    a,leg,alt,cheia=f; b=f'../img/{slug}/'
    al=f'alt="{e(alt[0])}" data-en="{e(alt[1])}"'
    if a.endswith('.mp4'):
        po=a.replace('.mp4','-poster.jpg'); w,h=Image.open(f'{P}/img/{slug}/{po}').size
        m=f'<video src="{b}{a}" poster="{b}{po}" width="{w}" height="{h}" autoplay muted loop playsinline preload="metadata" aria-label="{e(alt[0])}" data-en="{e(alt[1])}"></video>'
    else:
        a=re.sub(r'\.jpg$','.webp',a); w,h=Image.open(f'{P}/img/{slug}/{a}').size
        m=f'<img src="{b}{a}" width="{w}" height="{h}" {al} loading="lazy" decoding="async">'
    return f'<figure class="rv{" full" if cheia else ""}">{m}<figcaption>{L(leg)}</figcaption></figure>'
def pagina(i,c):
    s=c['slug'];ant,prox=CASOS[i-1],CASOS[(i+1)%len(CASOS)];url=U+s+'/';og=f'{U}img/{s}/{c["capa"]}'
    w,h=Image.open(f'{P}/img/{s}/{c["capa"]}').size;o=[]
    for b in c['blocos']:
        if b[0]=='t': o.append(f'<section class="body"><h2>{L(b[1])}</h2><div class="prose"><div class="pt" lang="pt-BR">{prosa(b[2][0])}</div><div class="en" lang="en">{prosa(b[2][1])}</div></div></section>')
        elif b[0]=='g': o.append('<div class="gal">'+''.join(fig(s,f) for f in b[1])+'</div>')
        else: o.append(f'<section class="dec"><h2>{L(("Decisões e trade-offs","Decisions and trade-offs"))}</h2><div class="cols">'+''.join(f'<div class="rv"><h3>{L(a)}</h3><p>{L(t)}</p></div>' for a,t in b[1])+'</div></section>')
    ld={"@context":"https://schema.org","@type":"CreativeWork","name":c['nome'],"url":url,"description":c['lead'][0],"inLanguage":["pt-BR","en"],"dateCreated":"2026","image":og,"sameAs":c['be'],"creator":{"@type":"Person","name":"Cassius Fraga","url":"https://cassiusfraga.com/"}}
    ti=[x+' · Cassius Fraga' for x in c['seo']]
    ex=f'<a class="lk" href="{c["extra"][1]}" target="_blank" rel="noopener">{L(c["extra"][0])}</a>' if 'extra' in c else ''
    ct=lambda l,val,h:f'<a class="ct" href="{h}"{"" if h[:4]!="http" else " target=_blank rel=noopener"}><span class="k">{l}</span><span>{val}</span><span class="ar" aria-hidden="true">↗</span></a>'
    return f'''<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{ti[0]}</title>
<meta name="description" content="{e(c['lead'][0])}">
<meta name="author" content="Cassius Fraga">
<link rel="canonical" href="{url}">
<meta property="og:type" content="article">
<meta property="og:site_name" content="Cassius Fraga">
<meta property="og:title" content="{ti[0]}">
<meta property="og:description" content="{e(c['lead'][0])}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{og}">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0c0b09">
<meta name="color-scheme" content="dark">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,100..900&family=JetBrains+Mono:wght@400;700&family=Lora:ital,wght@0,400..700;1,400..700&display=swap">
<link rel="stylesheet" href="../caso.css?v={v('caso.css')}">
<script>document.documentElement.classList.add('js')</script>
<script type="application/ld+json">{json.dumps(ld,ensure_ascii=False)}</script>
</head>
<body data-pt="{e(ti[0])}" data-en="{e(ti[1])}">
<nav class="top"><a class="logo" href="/">Cassius Fraga<i>.</i></a><div><button id="lang" type="button" aria-label="Switch language / Trocar idioma"><span data-l="en">EN</span> / <span data-l="pt">PT</span></button><a class="cta" href="mailto:cassiusfraga@gmail.com">{L(('Contrate-me','Hire me'))}</a></div></nav>
<main>
<header class="hero"><p class="crumb"><a href="/">{L(('← Projetos','← Work'))}</a></p><h1>{c['h1']}</h1>{L(c['lead'],'p','lead')}</header>
<dl class="meta">{''.join(f'<div><dt>{L(a)}</dt><dd>{L(b)}</dd></div>' for a,b in c['meta'])}</dl>
<figure class="cover"><img src="../img/{s}/{c['capa']}" width="{w}" height="{h}" alt="{e(c['capa_alt'][0])}" data-en="{e(c['capa_alt'][1])}" fetchpriority="high"></figure>
<section class="sum">{''.join(f'<div><h2>{L(a)}</h2><p>{L(t)}</p></div>' for a,t in c['resumo'])}</section>
{chr(10).join(o)}
<div class="links">{ex}<a class="lk" href="{c['be']}" target="_blank" rel="noopener">{L(('Ver no Behance ↗','See it on Behance ↗'))}</a></div>
<nav class="pn"><a href="../{ant['slug']}/"><span>← {L(('Anterior','Previous'))}</span><strong>{ant['nome']}</strong></a><a href="../{prox['slug']}/"><span>{L(('Próximo','Next'))} →</span><strong>{prox['nome']}</strong></a></nav>
<section class="contact"><p class="tag">{L(('Contato','Contact'))}</p><h2><span class="pt">Vamos<br><em>conversar?</em></span><span class="en" lang="en">Let’s<br><em>talk.</em></span></h2>
{ct('Email','cassiusfraga@gmail.com','mailto:cassiusfraga@gmail.com')}{ct('LinkedIn','linkedin.com/in/cassiusfraga','https://linkedin.com/in/cassiusfraga')}{ct('Behance','behance.net/meiodia','https://www.behance.net/meiodia')}</section>
</main>
<footer><p>© 2026 Cassius Fraga · Belo Horizonte, {L(('Brasil','Brazil'))}</p></footer>
<script src="../caso.js?v={v('caso.js')}" defer></script>
</body>
</html>
'''
for i,c in enumerate(CASOS):
    os.makedirs(f"{P}/{c['slug']}",exist_ok=True);open(f"{P}/{c['slug']}/index.html",'w').write(pagina(i,c));print(c['slug'],'ok')
