# Suivi des demandes d'actes

API Laravel 12 pour déposer des demandes d'actes (acte de naissance, casier judiciaire,
certificat de résidence) et les traiter. Une page web simple permet aussi de tout faire.

## Démarrer

Il faut PHP 8.4.1 ou plus, et Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Sous Windows, remplacez `cp` par `copy` et `touch database/database.sqlite` par `New-Item database/database.sqlite`.
Si `php artisan serve` ne démarre pas : `php -S 127.0.0.1:8000 -t public public/index.php`.

Ouvrez ensuite `http://127.0.0.1:8000`. Tests : `php artisan test`.

## Cycle de vie d'une demande

`deposee` → `en_cours` → `validee` ou `rejetee` (un rejet doit avoir un motif).
Une demande validée ou rejetée ne change plus.

## API

Envoyer `Accept: application/json`. Les erreurs sont en JSON, en français.

| Action | Requête | Corps |
|---|---|---|
| Déposer une demande | `POST /api/demandes` | `{"npi":"1234567890","type_acte":"acte_de_naissance","nombre_copies":2}` |
| Demandes d'un usager | `GET /api/usagers/{npi}/demandes` | filtre facultatif `?statut=en_cours`, 20 par page (`?page=2`) |
| Faire avancer | `PATCH /api/demandes/{id}/statut` | `{"statut":"en_cours"}` ou `{"statut":"rejetee","motif_rejet":"..."}` |
| Nombre par statut | `GET /api/demandes/statistiques` | `?npi=...` facultatif |

Règles : NPI de 10 chiffres, `type_acte` parmi `acte_de_naissance`, `casier_judiciaire`,
`certificat_de_residence`, copies de 1 à 5.

Codes de réponse : `201` créé, `200` ok, `422` saisie invalide, `409` action interdite
(saut d'étape, demande déjà terminée), `404` demande inconnue.

## Ce qui fonctionne

Tout le sujet : dépôt, consultation avec filtre, traitement selon le cycle de vie.
Bonus : pagination, nombre par statut, tests automatisés, page web.

## Ce qui manque

Pas d'authentification : n'importe qui peut déposer ou traiter une demande, car le sujet
ne le demande pas. Seul le statut courant est gardé, pas l'historique des changements.
