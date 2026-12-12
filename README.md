# Avicultura

Application web multi-fermes de gestion d'élevage avicole (Laravel 13, PHP 8.4, MySQL).
Projet ESMIA L3 SIO : Laravel, cryptographie RSA, Machine Learning.

## Fonctionnalités

- Trois rôles : administrateur (exploitations et utilisateurs), responsable (gestion complète de sa ferme), agent (saisies terrain).
- Isolation stricte entre fermes (portée globale + Policies) : une ressource étrangère renvoie 404.
- Bandes d'élevage, mortalités et pesées (corrections historisées), activités, distributions d'aliment.
- Stock protégé contre la concurrence : transaction, verrou de ligne, contrainte CHECK en base.
- Alertes de stock critique : événement après commit, listener, notification mail en file d'attente.
- Ventes avec recette automatique, finances et solde, tableaux de bord avec cache versionné.
- Observations sanitaires chiffrées (RSA-2048 OAEP/SHA-256 + AES-256-GCM).
- Prédiction du poids moyen (régression linéaire polynomiale écrite à la main).
- API REST v1 (Sanctum).

## Installation

Prérequis : PHP 8.4, MySQL, Composer, Python 3 avec `cryptography`, `numpy`, `scikit-learn`, `matplotlib`.

```
composer install
copy .env.example .env
php artisan key:generate
```

Dans `.env` : paramètres MySQL, puis

```
RSA_KEY_PASSPHRASE=une-longue-phrase-secrete
RSA_PYTHON=python
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

Créer les bases `avicultura` et `avicultura_test`, puis :

```
php artisan migrate:fresh --seed --seeder=DemoSeeder
php artisan chiffrement:generer-cles
```

(Générer les clés avant le seeder si l'on veut l'observation chiffrée de démonstration.)
Après toute nouvelle migration : `php artisan migrate:fresh --env=testing`.

## Lancement

```
php artisan serve
php artisan queue:work --stop-when-empty
```

Le second terminal envoie les courriels d'alerte (écrits dans `storage/logs/laravel.log`).

## Comptes de démonstration (mot de passe : Motdepasse1)

| Rôle | Courriel |
|---|---|
| Administrateur | admin@avicultura.test |
| Responsable | resp@avicultura.test |
| Agent | agent@avicultura.test |

## Commandes utiles

- Tests : `$env:XDEBUG_MODE="off"` puis `php artisan test` (280 tests).
- Démonstration de concurrence : `php artisan stock:demo-concurrence` (avec `--naif` pour montrer le défaut sans verrou).
- Modèle de prédiction : `python ml\entrainer_modele.py` (régénère `ml/modele_poids.json`).
- Clés RSA : `php artisan chiffrement:generer-cles` (`--force` rend les anciennes observations illisibles).

## API REST (`/api/v1`)

`POST /jetons`, `DELETE /jetons`, `GET /bandes`, `GET /bandes/{id}`, `GET /intrants`, `POST /mortalites`.
Authentification par jeton Bearer ; l'administrateur n'a pas accès.

## Limites connues

- Les données du modèle de prédiction sont synthétiques : les métriques mesurent l'ajustement à la simulation, pas à de vrais élevages.
- La clé privée RSA est détenue par le serveur (protégée par passphrase) : le chiffrement protège la base, pas contre un serveur compromis.
- Ventes, distributions, mouvements de stock et opérations financières ne sont pas modifiables : une erreur se corrige par un ajustement de stock ou une opération inverse.
- Corriger une mortalité ne recontrôle pas les pesées déjà saisies.
- La sécurité sous concurrence repose sur les verrous InnoDB ; PHPUnit ne peut pas la simuler, d'où la commande de démonstration.