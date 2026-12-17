<x-champ nom="nom" label="Nom complet" :valeur="$utilisateur->nom ?? null" />
<x-champ nom="email" label="Adresse e-mail" type="email" :valeur="$utilisateur->email ?? null" />
<x-champ nom="password" :label="isset($utilisateur) ? 'Nouveau mot de passe' : 'Mot de passe'" type="password" autocomplete="new-password" large
         :aide="isset($utilisateur) ? 'Laissez vide pour conserver le mot de passe actuel.' : '8 caractères minimum, lettres et chiffres'" />
