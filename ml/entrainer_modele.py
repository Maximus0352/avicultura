import json
import os
from datetime import datetime

import matplotlib

matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
from sklearn.linear_model import LinearRegression

GRAINE = 2026
ECHELLE_AGE = 50.0
DOSSIER = os.path.dirname(os.path.abspath(__file__))
COLONNES = ["bande_id", "age_jours", "taux_remplissage", "mortalite_cumulee_pct", "poids_moyen_kg"]


def courbe_gompertz(age):
    return 0.04 + 4.0 * np.exp(-np.exp(-0.08 * (age - 28.0)))


def generer(n_bandes=300, graine=GRAINE):
    rng = np.random.default_rng(graine)
    lignes = []
    for bande in range(n_bandes):
        remplissage = rng.uniform(0.5, 1.0)
        conduite = rng.normal(1.0, 0.05)
        mortalite_finale = rng.uniform(1.0, 8.0)
        nombre = int(rng.integers(4, 9))
        for age in np.sort(rng.choice(np.arange(3, 50), size=nombre, replace=False)):
            mortalite = mortalite_finale * age / 49.0 * rng.uniform(0.7, 1.3)
            poids = courbe_gompertz(age) * conduite
            poids -= 0.35 * (remplissage - 0.75) * age / 42.0
            poids -= 0.012 * mortalite
            poids += rng.normal(0.0, 0.04)
            lignes.append((bande, age, remplissage, mortalite, max(poids, 0.03)))
    return np.array(lignes, dtype=float)


def sauvegarder_csv(donnees):
    chemin = os.path.join(DOSSIER, "poids_synthetique.csv")
    np.savetxt(chemin, donnees, delimiter=",", header=",".join(COLONNES), comments="", fmt="%.6f")


def decouper_par_bande(donnees, graine=GRAINE):
    rng = np.random.default_rng(graine)
    bandes = rng.permutation(np.unique(donnees[:, 0]))
    n_test = int(round(len(bandes) * 0.2))
    n_val = int(round(len(bandes) * 0.2))
    test = bandes[:n_test]
    val = bandes[n_test:n_test + n_val]
    train = bandes[n_test + n_val:]
    return tuple(donnees[np.isin(donnees[:, 0], ids)] for ids in (train, val, test))


def caracteristiques(donnees, degre):
    age = donnees[:, 1] / ECHELLE_AGE
    puissances = [age ** k for k in range(1, degre + 1)]
    return np.column_stack(puissances + [donnees[:, 2], donnees[:, 3]])


def standardiser(X, mu=None, sigma=None):
    if mu is None:
        mu = X.mean(axis=0)
        sigma = X.std(axis=0)
    return (X - mu) / sigma, mu, sigma


def ajouter_constante(X):
    return np.column_stack([np.ones(len(X)), X])


def equations_normales(A, y):
    return np.linalg.solve(A.T @ A, A.T @ y)


def cout(A, y, beta):
    return float(np.mean((y - A @ beta) ** 2))


def gradient(A, y, beta):
    return -2.0 / len(y) * A.T @ (y - A @ beta)


def gradient_numerique(A, y, beta, h=1e-5):
    g = np.zeros(len(beta))
    for j in range(len(beta)):
        e_j = np.zeros(len(beta))
        e_j[j] = 1.0
        g[j] = (cout(A, y, beta + h * e_j) - cout(A, y, beta - h * e_j)) / (2 * h)
    return g


def descente_gradient(A, y, alpha=0.1, n_iter=5000):
    beta = np.zeros(A.shape[1])
    for _ in range(n_iter):
        beta = beta - alpha * gradient(A, y, beta)
    return beta


def mae(y, p):
    return float(np.mean(np.abs(y - p)))


def rmse(y, p):
    return float(np.sqrt(np.mean((y - p) ** 2)))


def r2(y, p):
    return float(1.0 - np.sum((y - p) ** 2) / np.sum((y - y.mean()) ** 2))


def ajuster(donnees, degre):
    Z, mu, sigma = standardiser(caracteristiques(donnees, degre))
    beta = equations_normales(ajouter_constante(Z), donnees[:, 4])
    return beta, mu, sigma


def predire(donnees, degre, beta, mu, sigma):
    Z, _, _ = standardiser(caracteristiques(donnees, degre), mu, sigma)
    return ajouter_constante(Z) @ beta


def choisir_degre(train, val, degres):
    resultats = {}
    for d in degres:
        beta, mu, sigma = ajuster(train, d)
        resultats[d] = (
            rmse(train[:, 4], predire(train, d, beta, mu, sigma)),
            rmse(val[:, 4], predire(val, d, beta, mu, sigma)),
        )
    meilleur = min(v[1] for v in resultats.values())
    retenu = min(d for d, v in resultats.items() if v[1] <= meilleur * 1.01)
    return retenu, resultats


def tracer_validation(resultats, retenu):
    degres = list(resultats)
    plt.figure(figsize=(6, 4))
    plt.plot(degres, [resultats[d][0] for d in degres], "o-", label="apprentissage")
    plt.plot(degres, [resultats[d][1] for d in degres], "s-", label="validation")
    plt.axvline(retenu, color="gray", linestyle="--")
    plt.xlabel("degré du polynôme en l'âge")
    plt.ylabel("RMSE (kg)")
    plt.legend()
    plt.tight_layout()
    plt.savefig(os.path.join(DOSSIER, "courbe_validation.png"), dpi=120)
    plt.close()


def tracer_predit_reel(y, pred):
    plt.figure(figsize=(5, 5))
    plt.scatter(y, pred, s=6, alpha=0.5)
    limites = [0, max(y.max(), pred.max()) * 1.05]
    plt.plot(limites, limites, "r--")
    plt.xlabel("poids réel (kg)")
    plt.ylabel("poids prédit (kg)")
    plt.tight_layout()
    plt.savefig(os.path.join(DOSSIER, "predit_vs_reel.png"), dpi=120)
    plt.close()


def predire_un(modele, age, remplissage, mortalite):
    x = [(age / modele["echelle_age"]) ** k for k in range(1, modele["degre"] + 1)] + [remplissage, mortalite]
    somme = modele["beta"][0]
    for j, valeur in enumerate(x):
        somme += modele["beta"][j + 1] * ((valeur - modele["mu"][j]) / modele["sigma"][j])
    return float(somme)


def verifier_descente(donnees):
    Z, _, _ = standardiser(caracteristiques(donnees, 1))
    A = ajouter_constante(Z)
    y = donnees[:, 4]
    beta_exact = equations_normales(A, y)
    beta_test = np.random.default_rng(0).normal(size=A.shape[1])
    assert np.allclose(gradient(A, y, beta_test), gradient_numerique(A, y, beta_test), rtol=1e-4)
    assert np.allclose(gradient(A, y, beta_exact), 0, atol=1e-8)
    assert np.allclose(descente_gradient(A, y, 0.1, 5000), beta_exact, atol=1e-4)


def main():
    donnees = generer()
    sauvegarder_csv(donnees)
    train, val, test = decouper_par_bande(donnees)
    print(f"Lignes : train {len(train)}, validation {len(val)}, test {len(test)}")
    print(f"Bandes : train {len(np.unique(train[:, 0]))}, validation {len(np.unique(val[:, 0]))}, test {len(np.unique(test[:, 0]))}")

    retenu, resultats = choisir_degre(train, val, range(1, 9))
    print("\nDegré | RMSE apprentissage | RMSE validation")
    for d, (a, v) in resultats.items():
        print(f"{d:5d} | {a:18.4f} | {v:15.4f}")
    print(f"Degré retenu (parcimonie) : {retenu}")
    tracer_validation(resultats, retenu)

    apprentissage = np.vstack([train, val])
    beta, mu, sigma = ajuster(apprentissage, retenu)

    Z_app, _, _ = standardiser(caracteristiques(apprentissage, retenu), mu, sigma)
    reference = LinearRegression().fit(Z_app, apprentissage[:, 4])
    assert np.isclose(beta[0], reference.intercept_, rtol=1e-5, atol=1e-6)
    assert np.allclose(beta[1:], reference.coef_, rtol=1e-5, atol=1e-6)
    verifier_descente(apprentissage)

    y_test = test[:, 4]
    pred_test = predire(test, retenu, beta, mu, sigma)
    pred_baseline = np.full(len(y_test), apprentissage[:, 4].mean())
    metriques = {
        "rmse_test": rmse(y_test, pred_test),
        "mae_test": mae(y_test, pred_test),
        "r2_test": r2(y_test, pred_test),
        "rmse_baseline_test": rmse(y_test, pred_baseline),
        "n_lignes_apprentissage": int(len(apprentissage)),
        "n_lignes_test": int(len(test)),
    }
    assert metriques["rmse_test"] < metriques["rmse_baseline_test"] * 0.5
    assert metriques["r2_test"] > 0.9
    tracer_predit_reel(y_test, pred_test)

    print("\nÉvaluation finale (une seule fois sur le test)")
    print(f"Baseline (moyenne)  : RMSE {metriques['rmse_baseline_test']:.4f} kg")
    print(f"Modèle degré {retenu}     : RMSE {metriques['rmse_test']:.4f} kg, MAE {metriques['mae_test']:.4f} kg, R2 {metriques['r2_test']:.4f}")
    print("Contrôles réussis : équations normales = scikit-learn, gradient = différences finies, descente = solution exacte")

    modele = {
        "version": 1,
        "genere_le": datetime.now().strftime("%Y-%m-%d %H:%M"),
        "donnees": "synthetiques",
        "degre": int(retenu),
        "echelle_age": ECHELLE_AGE,
        "age_min": int(donnees[:, 1].min()),
        "age_max": int(donnees[:, 1].max()),
        "variables": [f"(age/{ECHELLE_AGE:g})^{k}" for k in range(1, retenu + 1)] + ["taux_remplissage", "mortalite_cumulee_pct"],
        "mu": [float(v) for v in mu],
        "sigma": [float(v) for v in sigma],
        "beta": [float(v) for v in beta],
        "metriques": metriques,
    }
    with open(os.path.join(DOSSIER, "modele_poids.json"), "w", encoding="utf-8") as fichier:
        json.dump(modele, fichier, indent=2)

    exemples = []
    for age, remplissage, mortalite in [(7, 0.75, 1.0), (14, 0.6, 2.0), (28, 0.75, 3.0), (35, 0.9, 4.0), (42, 0.75, 3.5), (49, 0.5, 6.0)]:
        exemples.append({
            "age_jours": age,
            "taux_remplissage": remplissage,
            "mortalite_cumulee_pct": mortalite,
            "poids_predit": predire_un(modele, age, remplissage, mortalite),
        })
    with open(os.path.join(DOSSIER, "exemples_parite.json"), "w", encoding="utf-8") as fichier:
        json.dump(exemples, fichier, indent=2)

    print("\nFichiers écrits dans ml/ : modele_poids.json, exemples_parite.json, poids_synthetique.csv, courbe_validation.png, predit_vs_reel.png")


main()