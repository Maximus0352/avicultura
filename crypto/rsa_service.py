import base64
import json
import os
import sys

from cryptography.hazmat.primitives import hashes, serialization
from cryptography.hazmat.primitives.asymmetric import padding, rsa
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

VERSION = 1


def oaep():
    return padding.OAEP(
        mgf=padding.MGF1(algorithm=hashes.SHA256()),
        algorithm=hashes.SHA256(),
        label=None,
    )


def chemin(nom):
    return os.path.join(os.environ["RSA_KEY_DIR"], nom)


def passphrase():
    valeur = os.environ.get("RSA_KEY_PASSPHRASE", "")
    if len(valeur) < 12:
        raise ValueError("passphrase absente ou trop courte")
    return valeur.encode("utf-8")


def encoder(octets):
    return base64.b64encode(octets).decode("ascii")


def generer():
    mot_de_passe = passphrase()
    os.makedirs(os.environ["RSA_KEY_DIR"], exist_ok=True)
    privee = rsa.generate_private_key(public_exponent=65537, key_size=2048)
    with open(chemin("private.pem"), "wb") as fichier:
        fichier.write(
            privee.private_bytes(
                encoding=serialization.Encoding.PEM,
                format=serialization.PrivateFormat.PKCS8,
                encryption_algorithm=serialization.BestAvailableEncryption(mot_de_passe),
            )
        )
    with open(chemin("public.pem"), "wb") as fichier:
        fichier.write(
            privee.public_key().public_bytes(
                encoding=serialization.Encoding.PEM,
                format=serialization.PublicFormat.SubjectPublicKeyInfo,
            )
        )
    try:
        os.chmod(chemin("private.pem"), 0o600)
    except OSError:
        pass
    return {"ok": True}


def chiffrer(donnees):
    with open(chemin("public.pem"), "rb") as fichier:
        publique = serialization.load_pem_public_key(fichier.read())
    cle = AESGCM.generate_key(bit_length=256)
    nonce = os.urandom(12)
    contenu = AESGCM(cle).encrypt(
        nonce,
        donnees["texte"].encode("utf-8"),
        donnees["aad"].encode("utf-8"),
    )
    return {
        "v": VERSION,
        "ck": encoder(publique.encrypt(cle, oaep())),
        "n": encoder(nonce),
        "cf": encoder(contenu),
    }


def dechiffrer(donnees):
    if donnees.get("v") != VERSION:
        raise ValueError("version inconnue")
    with open(chemin("private.pem"), "rb") as fichier:
        privee = serialization.load_pem_private_key(fichier.read(), password=passphrase())
    cle = privee.decrypt(base64.b64decode(donnees["ck"]), oaep())
    texte = AESGCM(cle).decrypt(
        base64.b64decode(donnees["n"]),
        base64.b64decode(donnees["cf"]),
        donnees["aad"].encode("utf-8"),
    )
    return {"texte": texte.decode("utf-8")}


def main():
    try:
        commande = sys.argv[1]
        donnees = json.loads(sys.stdin.buffer.read().decode("utf-8") or "{}")
        actions = {
            "generer": lambda: generer(),
            "chiffrer": lambda: chiffrer(donnees),
            "dechiffrer": lambda: dechiffrer(donnees),
        }
        resultat = actions[commande]()
        code = 0
    except Exception as erreur:
        resultat = {"erreur": type(erreur).__name__}
        code = 1
    sys.stdout.write(json.dumps(resultat))
    sys.exit(code)


main()