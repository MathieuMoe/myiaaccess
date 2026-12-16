#!/usr/bin/env python3
"""
Cœur commun MyIAAccess : le dossier core/ est identique dans l'extension WordPress et dans le module PrestaShop.
Le même script sert dans les deux dépôts.

Dépôt WordPress (D:\\_project\\myiaaccess, dossier core/ de référence) :
  python tools/sync_core.py            → recalcule core/MANIFEST après une modification du cœur
Dépôt PrestaShop (D:\\_project\\myiaaccess-ps, dossier myiaaccess/core/) :
  python tools/sync_core.py            → copie le cœur depuis ..\\myiaaccess\\core (ou le chemin donné)
  python tools/sync_core.py D:\\autre\\myiaaccess
Les deux :
  python tools/sync_core.py --check    → vérifie que les fichiers correspondent à core/MANIFEST (utilisé par build.py)
"""
import hashlib, os, shutil, sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
IS_PS = os.path.isfile(os.path.join(ROOT, 'myiaaccess', 'myiaaccess.php'))
CORE = os.path.join(ROOT, 'myiaaccess', 'core') if IS_PS else os.path.join(ROOT, 'core')


def files(d):
    return sorted(f for f in os.listdir(d) if os.path.isfile(os.path.join(d, f)) and f != 'MANIFEST' and not f.startswith('.'))


def digest(p):
    # Fins de ligne normalisées : le même fichier donne la même empreinte sous Windows et sous Linux.
    return hashlib.sha256(open(p, 'rb').read().replace(b'\r\n', b'\n')).hexdigest()


def manifest(d):
    return ''.join('%s  %s\n' % (digest(os.path.join(d, f)), f) for f in files(d))


def check(d):
    mp = os.path.join(d, 'MANIFEST')
    if not os.path.isfile(mp):
        return ['core/MANIFEST absent : lancez python tools/sync_core.py']
    want = {}
    for line in open(mp, encoding='utf-8'):
        if line.strip():
            h, f = line.split(None, 1)
            want[f.strip()] = h
    errors = []
    for f in sorted(set(want) | set(files(d))):
        p = os.path.join(d, f)
        if f not in want:
            errors.append('core/%s : fichier absent du MANIFEST' % f)
        elif not os.path.isfile(p):
            errors.append('core/%s : fichier manquant' % f)
        elif digest(p) != want[f]:
            errors.append('core/%s : contenu différent du MANIFEST (le cœur doit être modifié dans le dépôt WordPress puis copié)' % f)
    return errors


def main():
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    if '--check' in sys.argv:
        errors = check(CORE)
        if errors:
            raise SystemExit('Cœur commun incohérent :\n  ' + '\n  '.join(errors))
        print('✔ cœur commun conforme (%d fichiers)' % len(files(CORE)))
        return
    if not IS_PS:
        open(os.path.join(CORE, 'MANIFEST'), 'w', encoding='utf-8', newline='\n').write(manifest(CORE))
        print('✔ core/MANIFEST recalculé (%d fichiers)' % len(files(CORE)))
        return
    src = os.path.join(args[0] if args else os.path.join(os.path.dirname(ROOT), 'myiaaccess'), 'core')
    if not os.path.isfile(os.path.join(src, 'load.php')):
        raise SystemExit('Cœur introuvable : ' + src)
    errors = check(src)
    if errors:
        raise SystemExit('Le cœur du dépôt WordPress ne correspond pas à son MANIFEST : lancez d’abord python tools/sync_core.py dans ce dépôt.\n  ' + '\n  '.join(errors))
    os.makedirs(CORE, exist_ok=True)
    for f in files(CORE):
        if f not in files(src):
            os.remove(os.path.join(CORE, f))
    for f in files(src) + ['MANIFEST']:
        shutil.copyfile(os.path.join(src, f), os.path.join(CORE, f))
    print('✔ cœur copié depuis %s (%d fichiers)' % (src, len(files(src))))
    errors = check(CORE)
    if errors:
        raise SystemExit('\n  '.join(errors))


if __name__ == '__main__':
    main()
