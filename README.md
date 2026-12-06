# Suivi des demandes d'actes

API Laravel 12 permettant à des usagers de déposer des demandes d'actes administratifs
(acte de naissance, casier judiciaire, certificat de résidence) et à un agent de les traiter.
Étude de cas « Développeur(se) junior(e) » — KoraGen / ASIN 2026.

## Installation et démarrage

Prérequis : **PHP 8.4.1 ou plus** (imposé par les versions de Symfony verrouillées dans `composer.lock`),
Composer, et SQLite *ou* MySQL.

```bash
git clone https://github.com/marc-web-spec/suivi-demandes-actes.git
cd suivi-demandes-actes
composer install
cp .env.example .env          # sous PowerShell : copy .env.example .env
php artisan key:generate
```

### Base de données

**Option A, SQLite (le plus simple, aucune installation)** : la configuration par défaut convient.

```bash
touch database/database.sqlite    # PowerShell : New-Item database/database.sqlite
php artisan migrate
```

**Option B, MySQL** : créez la base `suivi_demandes_actes`, puis dans `.env` :

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=suivi_demandes_actes
DB_USERNAME=root
DB_PASSWORD=
```

puis `php artisan migrate`.

### Lancer le serveur

```bash
php artisan serve
```

Si `artisan serve` ne démarre pas sous Windows, utilisez le serveur PHP directement :

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

L'application est alors sur `http://127.0.0.1:8000` (écran de consultation) et l'API sur `http://127.0.0.1:8000/api`.

### Lancer les tests

```bash
php artisan test
```

Les tests utilisent SQLite en mémoire : ils ne touchent pas à votre base.

## Description de l'API

Toutes les réponses sont en JSON, y compris les erreurs (messages en français).
Envoyez `Accept: application/json` et `Content-Type: application/json`.

### Cycle de vie

```
deposee ──► en_cours ──► validee
                    └──► rejetee   (motif obligatoire)
```

`validee` et `rejetee` sont des statuts finaux. Aucun retour en arrière ni saut d'étape.

### `POST /api/demandes` — déposer une demande

```json
{ "npi": "1234567890", "type_acte": "acte_de_naissance", "nombre_copies": 2 }
```

- `npi` : exactement 10 chiffres
- `type_acte` : `acte_de_naissance`, `casier_judiciaire` ou `certificat_de_residence`
- `nombre_copies` : entier de 1 à 5

Réponse `201` : la demande avec son `id` et le statut `deposee`. Un `statut` envoyé par le client est ignoré.
Entrée invalide : `422` avec le détail par champ.

### `GET /api/usagers/{npi}/demandes` — demandes d'un usager

De la plus récente à la plus ancienne, **20 par page**.

- `?statut=deposee|en_cours|validee|rejetee` : filtre facultatif
- `?page=2` : page suivante

Réponse `200` : `data` (liste), `links` et `meta` (pagination). `422` si le NPI ou le statut est invalide.

### `PATCH /api/demandes/{id}/statut` — faire avancer une demande

```json
{ "statut": "en_cours" }
{ "statut": "rejetee", "motif_rejet": "Pièce justificative illisible" }
```

- `200` : demande mise à jour
- `422` : statut inconnu, rejet sans `motif_rejet`, ou `motif_rejet` fourni pour un autre statut
- `409` : transition interdite (saut d'étape, retour en arrière, demande déjà validée ou rejetée)
- `404` : demande inexistante

### `GET /api/demandes/{id}` — détail d'une demande

### `GET /api/demandes/statistiques` — nombre de demandes par statut

`?npi=1234567890` limite le décompte à un usager. Tous les statuts sont présents, même à 0.

```json
{ "total": 3, "par_statut": { "deposee": 2, "en_cours": 0, "validee": 1, "rejetee": 0 } }
```

### Exemple de parcours

```bash
curl -X POST http://127.0.0.1:8000/api/demandes -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"npi":"1234567890","type_acte":"acte_de_naissance","nombre_copies":2}'

curl -X PATCH http://127.0.0.1:8000/api/demandes/1/statut -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"statut":"en_cours"}'

curl "http://127.0.0.1:8000/api/usagers/1234567890/demandes?statut=en_cours" -H "Accept: application/json"
```

## Choix de conception

- **Un seul modèle `Demande`**, identifiée par le NPI de l'usager. Il n'y a pas de table `usagers` : le sujet n'en demande pas.
- **Enums PHP** (`StatutDemande`, `TypeActe`) : les valeurs autorisées et les transitions sont définies à un seul endroit
  (`StatutDemande::transitionsPossibles()`).
- **Validation dans des Form Requests** (`app/Http/Requests`), logique de transition dans le contrôleur, présentation dans une `JsonResource`.
- Le changement de statut se fait dans une transaction avec verrou, pour éviter deux traitements simultanés de la même demande.
- Pas d'authentification : le sujet n'en demande pas (voir « Ce qui manque »).

## État d'avancement

| Élément | État |
|---|---|
| Déposer une demande (identifiant + statut `deposee`) | Fait |
| Consulter les demandes d'un usager (récent → ancien, filtre par statut) | Fait |
| Faire avancer le traitement (cycle de vie, rejet motivé, erreurs claires) | Fait |
| Bonus : pagination (20 par page) | Fait |
| Bonus : nombre de demandes par statut | Fait |
| Bonus : tests automatisés des règles de gestion | Fait (28 tests) |
| Bonus : écran simple de consultation (`/`) | Fait |

## Ce qui manque, et pourquoi

- **Authentification et rôles** : n'importe qui peut déposer une demande, consulter celles d'un NPI ou changer un statut.
  En production, il faudrait protéger les routes (Sanctum est installé) et réserver `PATCH .../statut` aux agents.
  Non fait car hors du périmètre du sujet.
- **Écran de traitement pour l'agent** : l'écran fourni sert uniquement à consulter. Le traitement se fait par l'API.
- **Historique des changements de statut** : seul le statut courant est conservé.
