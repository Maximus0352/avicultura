# Refonte de l'interface à partir du prototype v3

## Correspondance des 45 écrans

« Adapter » : l'écran existait, seule son interface change. « Compléter » : l'écran existait, des données ou des blocs du prototype ont été ajoutés.
Aucun écran n'était à développer entièrement. Les vues sont dans `resources/views/`.

| Prototype | Écran | Profil | Route(s) | Vue | Classe |
|---|---|---|---|---|---|
| login | Connexion | tous | `login` | auth/login | Adapter |
| profil | Mon profil | tous | `profil.*` | profil/edit | Adapter |
| dash-a | Tableau de bord | Admin | `dashboard` | admin/dashboard | Compléter (exploitations récentes) |
| dash-r | Tableau de bord | Responsable | `dashboard` | responsable/dashboard | Compléter (bandes, à traiter, causes) |
| dash-g | Tableau de bord | Agent | `dashboard` | agent/dashboard | Compléter (avancement des bandes) |
| exp | Exploitations | Admin | `exploitations.index`, `.statut` | admin/exploitations/index | Compléter (onglets) |
| exp-new, exp-edit | Créer, modifier | Admin | `exploitations.create/store/edit/update` | admin/exploitations/create, edit | Adapter |
| usr | Utilisateurs | Admin, Responsable | `utilisateurs.index`, `.statut` | utilisateurs/index | Adapter |
| usr-new, usr-edit | Créer, modifier | Admin, Responsable | `utilisateurs.create/store/edit/update` | utilisateurs/create, edit | Adapter |
| mon-exp | Mon exploitation | Responsable | `mon-exploitation.*` | responsable/exploitation | Adapter |
| pou, pou-new, pou-edit | Poulaillers | Responsable | `poulaillers.*` | poulaillers/ | Adapter (liste en cartes) |
| pro, pro-new, pro-edit | Productions | Responsable | `productions.*` | productions/ | Adapter |
| ban | Bandes | Responsable, Agent | `bandes.index` | bandes/index | Compléter (onglets) |
| ban-show | Fiche bande | Responsable, Agent | `bandes.show`, `.demarrer`, `.terminer`, `.annuler` | bandes/show | Compléter (cycle) |
| ban-new, ban-edit | Créer, modifier | Responsable | `bandes.create/store/edit/update` | bandes/create, edit | Adapter |
| mor, pes, act | Listes des saisies | Responsable, Agent | `mortalites.index`, `pesees.index`, `activites.index` | */index | Adapter |
| mor-new, pes-new, act-new | Saisies | Responsable, Agent | `*.create/store` | */create | Compléter (fiche de la bande) |
| mor-edit, pes-edit, act-edit | Corrections | Responsable | `*.edit/update` | */edit | Compléter (fiche de la bande) |
| obs, obs-show | Observations, lecture | Responsable, Agent | `observations.index/show` | observations/index, show | Adapter |
| obs-new | Nouvelle observation | Responsable, Agent | `observations.create/store` | observations/create | Compléter (fiche de la bande) |
| dis | Alimentation | Responsable, Agent | `distributions.index` | distributions/index | Adapter |
| dis-new | Distribution | Responsable, Agent | `distributions.create/store` | distributions/create | Compléter (fiche de la bande) |
| int | Intrants | Responsable, Agent | `intrants.index`, `.statut` | intrants/index | Compléter (onglets) |
| int-show | Fiche intrant | Responsable, Agent | `intrants.show`, `.mouvements.store` | intrants/show | Compléter (niveau de stock) |
| int-new, int-edit | Créer, modifier | Responsable | `intrants.create/store/edit/update` | intrants/create, edit | Adapter |
| ale | Alertes | Responsable, Agent | `alertes.index`, `.lue` | alertes/index | Compléter (onglets) |
| ven, ven-new | Ventes | Responsable | `ventes.index/create/store` | ventes/ | Adapter |
| fin, fin-new | Finances | Responsable | `finances.index/create/store` | finances/ | Compléter (onglets) |

## Ce qui n'a pas changé

Routes, migrations, base de données, services, policies, Form Requests, middlewares et chiffrement.

## Ce qui a changé

- Feuille de style du prototype (`public/css/avicultura.css`) et script réécrit (`public/js/avicultura.js`). Bootstrap et Chart.js ne sont plus chargés ; leurs fichiers restent dans `public/vendor/`.
- Composants Blade dans `resources/views/components/`, pagination et pages d'erreur dédiées. `sidebar` est remplacé par `navigation`.
- Contrôleurs : compteurs des onglets et données des tableaux de bord. Les écrans de saisie calculent les effectifs en une fois.
- `BandeElevage` : méthodes `ageEnJours()` et `dureeEnJours()`.
- Thèmes clair et sombre mémorisés, mise en page adaptée à la tablette et au mobile, confirmations en fenêtre modale.
- Les poulaillers s'affichent en cartes (tri par liste déroulante) et les alertes en fil.
- Les filtres s'appliquent dès la sélection.

## Limites

- Pas d'écrans de chargement animés comme dans le prototype : les pages sont rendues par le serveur.
- Testé sur PHP 8.3 et SQLite, pas sur PHP 8.4 et MySQL.
