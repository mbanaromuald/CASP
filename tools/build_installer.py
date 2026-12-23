#!/usr/bin/env python3
"""Construit install.php (monofichier) : python3 tools/build_installer.py [CODE] [sortie]"""
import base64, io, os, re, secrets, sys, zipfile
SRC = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
code = sys.argv[1] if len(sys.argv) > 1 else ''.join(secrets.choice('ABCDEFGHJKLMNPQRSTUVWXYZ23456789') for _ in range(10))
out = sys.argv[2] if len(sys.argv) > 2 else os.path.join(SRC, 'install.php')
version = open(os.path.join(SRC, 'VERSION')).read().strip()
EXCLUDE_DIRS = {'docs/old'}
def add(z, path, arc):
    z.write(path, arc)
buf = io.BytesIO()
with zipfile.ZipFile(buf, 'w', zipfile.ZIP_DEFLATED, 9) as z:
    for d in ['app', 'database']:
        for root, _, files in os.walk(os.path.join(SRC, d)):
            for f in files:
                p = os.path.join(root, f); add(z, p, os.path.relpath(p, SRC))
    # public/ aplati à la racine
    pub = os.path.join(SRC, 'public')
    for root, _, files in os.walk(pub):
        for f in files:
            p = os.path.join(root, f); rel = os.path.relpath(p, pub)
            if rel.startswith('cache/') and rel.endswith('.json'): continue
            if rel.startswith('uploads/') and f != '.htaccess': continue
            if rel == '.htaccess':
                h = open(p, encoding='utf-8').read()
                guard = ("RewriteEngine On\n# Dossiers internes : jamais accessibles depuis le web\n"
                         "RewriteRule ^(app|config|storage|database|docs|tools)(/|$) - [F,L]\n"
                         "RewriteRule ^(CHANGELOG\\.md|LISEZMOI\\.md|VERSION)$ - [F,L]\n")
                h = h.replace("RewriteEngine On\n", guard, 1)
                z.writestr('.htaccess', h); continue
            add(z, p, rel)
    for d in ['config', 'storage']:
        for root, _, files in os.walk(os.path.join(SRC, d)):
            for f in files:
                p = os.path.join(root, f); rel = os.path.relpath(p, SRC)
                if rel.endswith(('.sqlite', '.log', '.zip', '.lock')) or rel == 'config/config.php': continue
                add(z, p, rel)
    z.writestr('storage/logs/.gitkeep', ''); z.writestr('storage/backups/.gitkeep', ''); z.writestr('storage/queue/.gitkeep', ''); z.writestr('storage/docs/.gitkeep', '')
    for f in ['CHANGELOG.md', 'VERSION']: add(z, os.path.join(SRC, f), f)
    add(z, os.path.join(SRC, 'docs/LISEZMOI.md'), 'LISEZMOI.md'); add(z, os.path.join(SRC, 'docs/COUVERTURE.md'), 'docs/COUVERTURE.md')
    for f in ['selftest.php']: add(z, os.path.join(SRC, 'tools', f), 'tools/' + f)
    add(z, os.path.join(SRC, 'tools/sample/CASP_Database.xlsx'), 'tools/sample/CASP_Database.xlsx')
    for sub in ['docs']:
        for f in os.listdir(os.path.join(SRC, sub)):
            if f.endswith('.htaccess') or f == '.htaccess': z.write(os.path.join(SRC, sub, f), f'{sub}/{f}')
payload = base64.b64encode(buf.getvalue()).decode()
tpl = open(os.path.join(SRC, 'tools/installer_template.php'), encoding='utf-8').read()
tpl = tpl.replace('__INSTALL_CODE__', code).replace('__VERSION__', version)
assert tpl.rstrip().endswith('__halt_compiler();')
lines = '\n'.join(payload[i:i + 120] for i in range(0, len(payload), 120))
open(out, 'w', encoding='utf-8').write(tpl.rstrip() + '\n' + lines + '\n')
print('Code d\'installation :', code); print('Fichier :', out, round(os.path.getsize(out) / 1024), 'Ko'); print('Fichiers dans l\'archive :', len(zipfile.ZipFile(io.BytesIO(buf.getvalue())).namelist()))
