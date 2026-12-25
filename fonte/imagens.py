import sys,re,shutil,os
sys.path.insert(0,'fonte')
from casos import CASOS
from PIL import Image
A='/home/claude/acasadesign-blog/site/assets/img/'
O={'xingu4h-patient':A+'xingu4h-patient/','fatia':A+'fatia/','junta':A+'junta-junta/','casa-design':'/home/claude/drive/casa/'}
for c in CASOS:
    s=c['slug'];o=O[s];d=f'site/projetos/img/{s}/'
    fs=[f[0] for b in c['blocos'] if b[0]=='g' for f in b[1]]
    im=Image.open(o+c['capa']).convert('RGB');im.thumbnail((2000,2000));im.save(d+c['capa'],quality=86)
    for f in fs:
        if f.endswith('.mp4'): shutil.copy(o+f,d);shutil.copy(o+f.replace('.mp4','-poster.jpg'),d)
        elif f.endswith('.jpg'):
            im=Image.open(o+f).convert('RGB');im.thumbnail((1800,1800));im.save(d+f[:-4]+'.webp',quality=84,method=5)
        else: shutil.copy(o+f,d)
