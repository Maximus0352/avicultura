"""Service de chiffrement AES-128-ECB appelé par Laravel (AesEcbService).

Protocole : commande en argv[1] (chiffrer | dechiffrer), JSON sur stdin,
JSON sur stdout. La clé arrive par la variable d'environnement AES_KEY
(32 caractères hexadécimaux), jamais par argv ni dans le code.
En cas d'échec, seul le nom de l'erreur est renvoyé (rien de sensible).
"""
import base64
import binascii
import json
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

import aes_ecb  # noqa: E402

VERSION = 2  # 1 = ancien format RSA-OAEP + AES-GCM


def cle():
    valeur = os.environ.get("AES_KEY", "")
    if not re.fullmatch(r"[0-9a-fA-F]{32}", valeur):
        raise ValueError("AES_KEY absente ou invalide (32 caractères hexadécimaux attendus)")
    return bytes.fromhex(valeur)


def chiffrer(donnees):
    brut = donnees["texte"].encode("utf-8")
    chiffre = aes_ecb.ecb_chiffrer(brut, cle())
    return {"v": VERSION, "cf": base64.b64encode(chiffre).decode("ascii")}


def dechiffrer(donnees):
    if donnees.get("v") != VERSION:
        raise ValueError("version inconnue")
    chiffre = base64.b64decode(donnees["cf"], validate=True)
    clair = aes_ecb.ecb_dechiffrer(chiffre, cle())
    return {"texte": clair.decode("utf-8")}


def main():
    try:
        commande = sys.argv[1]
        donnees = json.loads(sys.stdin.buffer.read().decode("utf-8") or "{}")
        actions = {
            "chiffrer": lambda: chiffrer(donnees),
            "dechiffrer": lambda: dechiffrer(donnees),
        }
        resultat = actions[commande]()
        code = 0
    except (binascii.Error, KeyError, ValueError, UnicodeDecodeError, IndexError) as erreur:
        resultat = {"erreur": type(erreur).__name__}
        code = 1
    sys.stdout.write(json.dumps(resultat))
    sys.exit(code)


main()
