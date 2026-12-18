"""AES-128 en mode ECB, implémentation de l'exercice.

Dérivé du code fourni (bytes_to_state, sub_bytes, shift_rows, mix_columns,
add_round_key, key_expansion). Ajouts par rapport à l'exercice :
  - le déchiffrement (InvSubBytes, InvShiftRows, InvMixColumns) ;
  - le bourrage PKCS#7 réversible à la place du bourrage par octets nuls
    (qui tronquait les textes finissant par \\x00 et ne marchait pas pour un texte vide) ;
  - plus aucun print : les affichages d'étapes sont dans afficher_etat(), à appeler à la main.

LIMITES (mode ECB) : deux blocs identiques donnent deux chiffrés identiques,
aucune authentification n'est fournie (un bloc peut être modifié, supprimé ou
déplacé sans détection) et il n'y a ni nonce ni IV.
"""

TAILLE_BLOC = 16

SBOX = [
    0x63, 0x7c, 0x77, 0x7b, 0xf2, 0x6b, 0x6f, 0xc5, 0x30, 0x01, 0x67, 0x2b, 0xfe, 0xd7, 0xab, 0x76,
    0xca, 0x82, 0xc9, 0x7d, 0xfa, 0x59, 0x47, 0xf0, 0xad, 0xd4, 0xa2, 0xaf, 0x9c, 0xa4, 0x72, 0xc0,
    0xb7, 0xfd, 0x93, 0x26, 0x36, 0x3f, 0xf7, 0xcc, 0x34, 0xa5, 0xe5, 0xf1, 0x71, 0xd8, 0x31, 0x15,
    0x04, 0xc7, 0x23, 0xc3, 0x18, 0x96, 0x05, 0x9a, 0x07, 0x12, 0x80, 0xe2, 0xeb, 0x27, 0xb2, 0x75,
    0x09, 0x83, 0x2c, 0x1a, 0x1b, 0x6e, 0x5a, 0xa0, 0x52, 0x3b, 0xd6, 0xb3, 0x29, 0xe3, 0x2f, 0x84,
    0x53, 0xd1, 0x00, 0xed, 0x20, 0xfc, 0xb1, 0x5b, 0x6a, 0xcb, 0xbe, 0x39, 0x4a, 0x4c, 0x58, 0xcf,
    0xd0, 0xef, 0xaa, 0xfb, 0x43, 0x4d, 0x33, 0x85, 0x45, 0xf9, 0x02, 0x7f, 0x50, 0x3c, 0x9f, 0xa8,
    0x51, 0xa3, 0x40, 0x8f, 0x92, 0x9d, 0x38, 0xf5, 0xbc, 0xb6, 0xda, 0x21, 0x10, 0xff, 0xf3, 0xd2,
    0xcd, 0x0c, 0x13, 0xec, 0x5f, 0x97, 0x44, 0x17, 0xc4, 0xa7, 0x7e, 0x3d, 0x64, 0x5d, 0x19, 0x73,
    0x60, 0x81, 0x4f, 0xdc, 0x22, 0x2a, 0x90, 0x88, 0x46, 0xee, 0xb8, 0x14, 0xde, 0x5e, 0x0b, 0xdb,
    0xe0, 0x32, 0x3a, 0x0a, 0x49, 0x06, 0x24, 0x5c, 0xc2, 0xd3, 0xac, 0x62, 0x91, 0x95, 0xe4, 0x79,
    0xe7, 0xc8, 0x37, 0x6d, 0x8d, 0xd5, 0x4e, 0xa9, 0x6c, 0x56, 0xf4, 0xea, 0x65, 0x7a, 0xae, 0x08,
    0xba, 0x78, 0x25, 0x2e, 0x1c, 0xa6, 0xb4, 0xc6, 0xe8, 0xdd, 0x74, 0x1f, 0x4b, 0xbd, 0x8b, 0x8a,
    0x70, 0x3e, 0xb5, 0x66, 0x48, 0x03, 0xf6, 0x0e, 0x61, 0x35, 0x57, 0xb9, 0x86, 0xc1, 0x1d, 0x9e,
    0xe1, 0xf8, 0x98, 0x11, 0x69, 0xd9, 0x8e, 0x94, 0x9b, 0x1e, 0x87, 0xe9, 0xce, 0x55, 0x28, 0xdf,
    0x8c, 0xa1, 0x89, 0x0d, 0xbf, 0xe6, 0x42, 0x68, 0x41, 0x99, 0x2d, 0x0f, 0xb0, 0x54, 0xbb, 0x16,
]

# S-box inverse, calculée depuis SBOX (évite une seconde table à recopier).
INV_SBOX = [0] * 256
for _i, _v in enumerate(SBOX):
    INV_SBOX[_v] = _i

RCON = [0x01, 0x02, 0x04, 0x08, 0x10, 0x20, 0x40, 0x80, 0x1B, 0x36]


class ErreurAes(ValueError):
    """Entrée invalide : clé, longueur de chiffré, bourrage."""


# --- STATE -----------------------------------------------------------------

def bytes_to_state(block: bytes):
    if len(block) != TAILLE_BLOC:
        raise ErreurAes("Un bloc doit faire 16 octets")
    state = [[0] * 4 for _ in range(4)]
    for i in range(16):
        state[i % 4][i // 4] = block[i]
    return state


def state_to_bytes(state) -> bytes:
    return bytes(state[r][c] for c in range(4) for r in range(4))


# --- TRANSFORMATIONS -------------------------------------------------------

def sub_bytes(state, sbox=SBOX):
    for r in range(4):
        for c in range(4):
            state[r][c] = sbox[state[r][c]]
    return state


def shift_rows(state):
    for r in range(1, 4):
        state[r] = [state[r][(c + r) % 4] for c in range(4)]
    return state


def inv_shift_rows(state):
    for r in range(1, 4):
        state[r] = [state[r][(c - r) % 4] for c in range(4)]
    return state


def xtime(x):
    if x & 0x80:
        return ((x << 1) ^ 0x1B) & 0xFF
    return (x << 1) & 0xFF


def mul2(x):
    return xtime(x)


def mul3(x):
    return mul2(x) ^ x


def mul9(x):
    x2 = mul2(x)
    x8 = mul2(mul2(x2))
    return x8 ^ x


def mul11(x):
    x2 = mul2(x)
    x8 = mul2(mul2(x2))
    return x8 ^ x2 ^ x


def mul13(x):
    x4 = mul2(mul2(x))
    x8 = mul2(x4)
    return x8 ^ x4 ^ x


def mul14(x):
    x2 = mul2(x)
    x4 = mul2(x2)
    x8 = mul2(x4)
    return x8 ^ x4 ^ x2


def mix_single_column(col):
    a0, a1, a2, a3 = col
    return [
        mul2(a0) ^ mul3(a1) ^ a2 ^ a3,
        a0 ^ mul2(a1) ^ mul3(a2) ^ a3,
        a0 ^ a1 ^ mul2(a2) ^ mul3(a3),
        mul3(a0) ^ a1 ^ a2 ^ mul2(a3),
    ]


def inv_mix_single_column(col):
    a0, a1, a2, a3 = col
    return [
        mul14(a0) ^ mul11(a1) ^ mul13(a2) ^ mul9(a3),
        mul9(a0) ^ mul14(a1) ^ mul11(a2) ^ mul13(a3),
        mul13(a0) ^ mul9(a1) ^ mul14(a2) ^ mul11(a3),
        mul11(a0) ^ mul13(a1) ^ mul9(a2) ^ mul14(a3),
    ]


def _appliquer_colonnes(state, fonction):
    for c in range(4):
        nouvelle = fonction([state[r][c] for r in range(4)])
        for r in range(4):
            state[r][c] = nouvelle[r]
    return state


def mix_columns(state):
    return _appliquer_colonnes(state, mix_single_column)


def inv_mix_columns(state):
    return _appliquer_colonnes(state, inv_mix_single_column)


def add_round_key(state, round_key):
    for r in range(4):
        for c in range(4):
            state[r][c] ^= round_key[4 * c + r]
    return state


# --- EXPANSION DE LA CLÉ ---------------------------------------------------

def rot_word(word):
    return word[1:] + word[:1]


def sub_word(word, sbox=SBOX):
    return [sbox[octet] for octet in word]


def key_expansion(key: bytes, sbox=SBOX, rcon=RCON):
    if len(key) != 16:
        raise ErreurAes("La clé AES-128 doit faire 16 octets")
    words = [list(key[i:i + 4]) for i in range(0, 16, 4)]
    for i in range(4, 44):
        temp = words[i - 1].copy()
        if i % 4 == 0:
            temp = sub_word(rot_word(temp), sbox)
            temp[0] ^= rcon[i // 4 - 1]
        words.append([words[i - 4][j] ^ temp[j] for j in range(4)])
    return [sum(words[i:i + 4], []) for i in range(0, 44, 4)]


# --- BLOC ------------------------------------------------------------------

def chiffrer_bloc(block: bytes, round_keys) -> bytes:
    state = add_round_key(bytes_to_state(block), round_keys[0])
    for i in range(1, 10):
        state = add_round_key(mix_columns(shift_rows(sub_bytes(state))), round_keys[i])
    state = add_round_key(shift_rows(sub_bytes(state)), round_keys[10])
    return state_to_bytes(state)


def dechiffrer_bloc(block: bytes, round_keys) -> bytes:
    state = add_round_key(bytes_to_state(block), round_keys[10])
    for i in range(9, 0, -1):
        state = inv_shift_rows(state)
        state = sub_bytes(state, INV_SBOX)
        state = add_round_key(state, round_keys[i])
        state = inv_mix_columns(state)
    state = sub_bytes(inv_shift_rows(state), INV_SBOX)
    state = add_round_key(state, round_keys[0])
    return state_to_bytes(state)


def afficher_etat(state, label=""):
    """Aide pédagogique : n'est jamais appelée par le chiffrement."""
    print(label)
    for r in range(4):
        print(" ".join(f"{state[r][c]:02x}" for c in range(4)))
    print()


# --- BOURRAGE PKCS#7 -------------------------------------------------------

def bourrer(data: bytes) -> bytes:
    n = TAILLE_BLOC - (len(data) % TAILLE_BLOC)
    return data + bytes([n]) * n


def debourrer(data: bytes) -> bytes:
    if not data or len(data) % TAILLE_BLOC != 0:
        raise ErreurAes("Longueur de données invalide")
    n = data[-1]
    if n < 1 or n > TAILLE_BLOC or data[-n:] != bytes([n]) * n:
        raise ErreurAes("Bourrage invalide (clé incorrecte ou données altérées)")
    return data[:-n]


# --- ECB -------------------------------------------------------------------

def ecb_chiffrer(message: bytes, key: bytes) -> bytes:
    round_keys = key_expansion(key)
    data = bourrer(message)
    return b"".join(
        chiffrer_bloc(data[i:i + TAILLE_BLOC], round_keys)
        for i in range(0, len(data), TAILLE_BLOC)
    )


def ecb_dechiffrer(chiffre: bytes, key: bytes) -> bytes:
    if not chiffre or len(chiffre) % TAILLE_BLOC != 0:
        raise ErreurAes("Longueur du chiffré invalide")
    round_keys = key_expansion(key)
    clair = b"".join(
        dechiffrer_bloc(chiffre[i:i + TAILLE_BLOC], round_keys)
        for i in range(0, len(chiffre), TAILLE_BLOC)
    )
    return debourrer(clair)
