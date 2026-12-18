"""Tests Python du module crypto/aes_ecb.py. Lancer : python -m unittest discover tests/Python"""
import os
import sys
import unittest

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "..", "crypto"))
import aes_ecb as a  # noqa: E402

CLE = bytes.fromhex("000102030405060708090a0b0c0d0e0f")


class TestAesEcb(unittest.TestCase):
    def test_vecteur_fips_197(self):
        rk = a.key_expansion(CLE)
        clair = bytes.fromhex("00112233445566778899aabbccddeeff")
        chiffre = a.chiffrer_bloc(clair, rk)
        self.assertEqual(chiffre.hex(), "69c4e0d86a7b0430d8cdb78070b4c55a")
        self.assertEqual(a.dechiffrer_bloc(chiffre, rk), clair)

    def test_aller_retour_toutes_longueurs(self):
        for n in (0, 1, 15, 16, 17, 31, 32, 33, 1000):
            m = os.urandom(n)
            self.assertEqual(a.ecb_dechiffrer(a.ecb_chiffrer(m, CLE), CLE), m)

    def test_octets_nuls_finaux_conserves(self):
        self.assertEqual(a.ecb_dechiffrer(a.ecb_chiffrer(b"abc\x00\x00", CLE), CLE), b"abc\x00\x00")

    def test_conforme_a_openssl_si_disponible(self):
        try:
            from cryptography.hazmat.primitives import padding
            from cryptography.hazmat.primitives.ciphers import Cipher, algorithms, modes
        except ImportError:
            self.skipTest("module cryptography absent")
        for n in (0, 5, 16, 100):
            m = os.urandom(n)
            p = padding.PKCS7(128).padder()
            c = Cipher(algorithms.AES(CLE), modes.ECB()).encryptor()
            attendu = c.update(p.update(m) + p.finalize()) + c.finalize()
            self.assertEqual(a.ecb_chiffrer(m, CLE), attendu)

    def test_entrees_invalides(self):
        with self.assertRaises(a.ErreurAes):
            a.ecb_chiffrer(b"x", b"trop-court")
        with self.assertRaises(a.ErreurAes):
            a.ecb_dechiffrer(b"", CLE)
        with self.assertRaises(a.ErreurAes):
            a.ecb_dechiffrer(b"1" * 15, CLE)

    def test_mauvaise_cle(self):
        chiffre = a.ecb_chiffrer(b"Coryza infectieuse", CLE)
        autre = bytes.fromhex("ffeeddccbbaa99887766554433221100")
        try:
            self.assertNotEqual(a.ecb_dechiffrer(chiffre, autre), b"Coryza infectieuse")
        except a.ErreurAes:
            pass

    def test_ecb_deux_blocs_identiques_donnent_deux_chiffres_identiques(self):
        c = a.ecb_chiffrer(b"A" * 32, CLE)
        self.assertEqual(c[:16], c[16:32])


if __name__ == "__main__":
    unittest.main()
