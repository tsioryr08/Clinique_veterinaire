# Guide d'installation et de démonstration — Clinique vétérinaire

Application de gestion développée en binôme (ITUniversity, L3), avec FlightPHP et SQLite.

---

## Prérequis

- PHP 8.1 ou supérieur (8.3 recommandé)
- Extension PHP `gd` activée, avec support **WebP** (nécessaire pour les photos des animaux)
- Composer
- Extensions PHP `pdo` et `pdo_sqlite` (généralement incluses par défaut)

Pour vérifier que `gd` et le WebP sont bien actifs :
```bash
php -r "var_dump(extension_loaded('gd'), function_exists('imagewebp'));"
```
Les deux doivent afficher `bool(true)`. Si `gd` n'est pas actif, ouvrez le fichier `php.ini` utilisé (`php --ini` indique son chemin) et retirez le `;` devant la ligne `extension=gd`.

---

## Installation

```bash
git clone <https://github.com/tsioryr08/Clinique_veterinaire.git> (c est l adresse du depot)

cd Clinique_veterinaire
git checkout dev
composer install
```

Copier le fichier d'environnement :
```bash
cp .env.example .env
```
Le fichier `.env` par défaut utilise SQLite (`DB_DRIVER=sqlite`), aucune autre configuration n'est nécessaire.

---

## Créer la base de données

Cette commande assemble les scripts SQL (schéma + données de démonstration) et crée le fichier `database/clinique.sqlite`. Elle **efface et recrée** la base à chaque exécution :

```bash
php database/init.php
```

Un message confirme la création, avec le nombre de lignes insérées par table.

---

## Lancer le projet

```bash
php -S localhost:8000 -t public
```

Puis ouvrir : **http://localhost:8000**

---

## Comptes de démonstration

Mot de passe commun à tous les comptes : **`Clinique2026!`**

| Rôle | E-mail | Accès |
|---|---|---|
| Administrateur | `admin@clinique.mg` | Tout, y compris la liste des comptes et la suppression définitive |
| Gestionnaire | `gestion@clinique.mg` | Clients, animaux, commandes, catalogue, tableau de bord |
| Utilisateur (client inscrit) | `hanta@example.mg` | Son profil, ses animaux, son historique |
| Utilisateur (client inscrit) | `mamy@example.mg` | Son profil, ses animaux, son historique |

Ces comptes ont déjà l'adresse e-mail vérifiée, pour tester directement les fonctionnalités sans passer par l'étape de vérification.

---

## Parcours de test suggérés

**En visiteur (non connecté) :**
- Page d'accueil (`/`) : services proposés, horaires, contact
- Lien "Connexion" dans l'en-tête, et parcours de prise de rendez-vous (`/rdv`)
- Inscription (`/register`), mot de passe oublié (`/mot-de-passe-oublie`)

**En tant que client (`hanta@example.mg`) :**
- Connexion, puis `/profil` (modifier ses informations, changer son mot de passe)
- `/profil/preferences` : langue de l'interface (fr/en — change la navigation et le pied de page) et préférence de notifications
- `/verifier-email` : statut de vérification, renvoi d'un lien (compte déjà vérifié au départ ; le lien est affiché directement à l'écran, limitation de démonstration sans envoi d'e-mail réel)
- `/animaux` : voir ses animaux, en ajouter un avec des photos (facultatif)
- `/historique` : historique des événements de ses animaux, avec filtres
- `/commandes` : ses rendez-vous/commandes, avec l'historique des changements de statut sur le détail d'un rendez-vous

**En tant que Gestionnaire (`gestion@clinique.mg`) :**
- `/clients` : liste, recherche, tri, pagination, détail d'un client
- Suppression d'un client avec des animaux liés → refusée avec message clair
- Création d'un client sans animaux, puis suppression → acceptée
- `/commandes` : changer le statut d'une commande (validée, livrée, annulée)
- `/gestion/services` et `/gestion/categories` : gestion du catalogue
- `/gestion/pharmacie` : suivi du stock des produits, alerte "stock bas" sous le seuil défini
- `/tableau-de-bord` : indicateurs (rendez-vous du jour, chiffre d'affaires, demandes en attente), avec choix de période, et alertes (stock bas pharmacie, commandes en retard) visibles en haut de page

**En tant qu'Administrateur (`admin@clinique.mg`) :**
- `/admin/comptes` : liste des comptes (rôle, date de création)
- `/admin/journal` : journal des actions sensibles (suppressions, restaurations, changements de rôle/statut...)
- `/admin/corbeille` : éléments supprimés (clients, animaux, commandes), restauration ou suppression définitive — chaque action est journalisée dans `/admin/journal`
- Tout ce que peut faire le Gestionnaire

**Sécurité à tester :**
- 5 mots de passe erronés sur un compte → blocage temporaire (message clair, même avec le bon mot de passe ensuite)
- Rester inactif plusieurs minutes puis recharger une page protégée → déconnexion automatique avec message
- Accéder à `/clients` sans être Gestionnaire/Administrateur → page d'erreur d'accès refusé habillée
- Accéder à `/admin/comptes` en étant Gestionnaire (pas Administrateur) → page d'erreur d'accès refusé habillée
- Accéder à une page inexistante → page 404 habillée

**Robustesse / expérience utilisateur :**
- Couper la connexion réseau (ou le mode avion) sur une page ouverte → bandeau "Connexion perdue" ; la rétablir → bandeau "Connexion rétablie" qui disparaît après quelques secondes
- Commencer à remplir un formulaire long (ex. création d'un animal), recharger la page avant d'envoyer → le contenu saisi est restauré depuis le brouillon local du navigateur

---

## Relancer avec des données fraîches

Pour repartir d'une base propre à tout moment (par exemple avant une nouvelle démonstration) :
```bash
php database/init.php
```