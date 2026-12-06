from docx import Document
from zipfile import ZipFile
from lxml import etree
from pathlib import Path
import json,hashlib
p=Path(r'C:/Users/CASSANDRA DARUCA/Downloads/Web_Systems_and_Technologies_Project_Documentation_Template5.docx')
d=Document(p)
for i,x in enumerate(d.paragraphs):
 print(i,repr(x.text[:100]),x.style.name,[(r.font.name,r.font.size.pt if r.font.size else None,r.bold) for r in x.runs[:1]], 'break',len(x._p.xpath('.//w:br')),'sect',len(x._p.xpath('.//w:sectPr')))
for s in d.styles:
 if s.type==1: print('STYLE',s.name,s.font.name,s.font.size.pt if s.font.size else None,s.paragraph_format.line_spacing,s.paragraph_format.space_after)
z=ZipFile(p)
inventory={n:{'size':len(z.read(n)),'sha256':hashlib.sha256(z.read(n)).hexdigest()} for n in z.namelist()}
Path(__file__).with_name('template-parts.json').write_text(json.dumps(inventory,indent=2))
for n in z.namelist():
 if n.startswith('word/header') or n.startswith('word/footer'):
  print(n,etree.fromstring(z.read(n)).xpath('//*[local-name()="t"]/text()'))
print('defaults',etree.tostring(d.styles.element).decode()[:1500])
