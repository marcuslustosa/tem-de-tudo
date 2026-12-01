"""Gera public/fonts/material-symbols-winvo.woff2 so com os icones que o app usa.

Uso (da pasta backend):
  npm i --prefix <pasta temporaria> material-symbols
  python scripts/gerar_fonte_de_icones.py <pasta temporaria>/node_modules/material-symbols
Precisa de: pip install fonttools brotli
Rode de novo sempre que um icone novo entrar em HTML, JS, seeders ou migrations.
"""
import glob
import re
import sys
from io import BytesIO
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

pacote = Path(sys.argv[1])
raiz = Path(__file__).resolve().parent.parent
saida = raiz / 'public/fonts/material-symbols-winvo.woff2'

padroes = ['public/*.html', 'public/js/*.js', 'resources/views/**/*.php', 'app/**/*.php', 'database/**/*.php']
texto = ''.join(Path(f).read_text(encoding='utf8', errors='ignore') + '\n' for p in padroes for f in glob.glob(str(raiz / p), recursive=True))
candidatos = set(re.findall(r'[a-z][a-z0-9_]*', texto))

fonte = TTFont(pacote / 'material-symbols-outlined.woff2')
cmap = fonte.getBestCmap()
ligaduras = {}
for lookup in fonte['GSUB'].table.LookupList.Lookup:
    for tabela in lookup.SubTable:
        tabela = getattr(tabela, 'ExtSubTable', tabela)
        for primeiro, lista in getattr(tabela, 'ligatures', {}).items():
            for lig in lista:
                ligaduras[(primeiro, *lig.Component)] = lig.LigGlyph

letra_do_glifo = {glifo: chr(codigo) for codigo, glifo in cmap.items()}
nomes = {''.join(letra_do_glifo.get(g, '?') for g in sequencia): glifo for sequencia, glifo in ligaduras.items()}
usados = sorted(candidatos & set(nomes))
glifos = {nomes[t] for t in usados}

fonte = instancer.instantiateVariableFont(fonte, {'GRAD': 0, 'opsz': 24})
memoria = BytesIO()
fonte.save(memoria)
memoria.seek(0)
fonte = TTFont(memoria)
opcoes = subset.Options()
opcoes.layout_features = ['rlig', 'rclt', 'liga']
opcoes.layout_closure = False
opcoes.flavor = 'woff2'
subsetter = subset.Subsetter(opcoes)
subsetter.populate(glyphs=sorted(glifos), unicodes=[ord(c) for c in 'abcdefghijklmnopqrstuvwxyz0123456789_'])
subsetter.subset(fonte)
fonte.flavor = 'woff2'
fonte.save(saida)
print(f'{len(glifos)} icones, {saida.stat().st_size} bytes')
