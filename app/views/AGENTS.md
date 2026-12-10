# AGENTS — Views (PHP natif)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

> **Changement de convention (décembre 2026) :** ce projet n'utilise plus Twig.
> Le cahier des charges de l'université impose FlightPHP + SQLite uniquement ;
> Twig a été retiré (`composer.json`, `services.php`) au profit de vues PHP
> natives rendues par `App\Utils\View`. Toute mention de Twig ailleurs dans ce
> dépôt (anciens commentaires, docs génériques) est obsolète.

## Purpose

HTML (et fragments) uniquement. Fichiers **`.php`** sous `app/views/`, inclus
par `App\Utils\View` (voir `app/config/services.php`). Pas de logique métier
ni d'accès base de données dans une vue.

## Nuances (faciles à rater)

1. **Rendu :** les contrôleurs appellent `$app->render('nom', $data)`, mappé
   dans `services.php` vers `App\Utils\View::render()`. Le nom de template
   omet `.php` (ajouté automatiquement).
2. **Layout en deux passes :** `View::render()` inclut d'abord la vue (le
   contenu produit devient `$content`), puis inclut `layout.php` en lui
   passant `$content` + les données. Pas de blocks façon Twig : une vue peut
   définir `$title = '...';` en tête de fichier, cette variable est
   automatiquement remontée au layout.
3. **Fragment sans layout :** passer `'layout' => null` dans `$data` pour un
   rendu sans l'enveloppe HTML (ex. réponse partielle).
4. **Données toujours disponibles :** `App\Utils\Auth::view($data)` fusionne
   `user`, `csrf`, `flash`, `clinic_name`, `base_url`, `csp_nonce` dans
   `$data`. Un contrôleur qui affiche une page doit passer par `Auth::view()`
   (ou fournir ces clés lui-même) pour que `layout.php` ait tout ce qu'il lui
   faut — sinon des valeurs par défaut sûres s'appliquent (voir `layout.php`).
5. **Échappement : toujours manuel.** `e($valeur)` (fonction globale définie
   dans `app/Utils/helpers.php`, chargée via l'autoload Composer `files`)
   échappe avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. **Aucune
   exception**, y compris pour des données venant de la base. N'utilisez
   jamais `echo $variable` brut pour une donnée affichée à l'utilisateur.
6. **Pas de logique métier :** pas d'appel DB, pas de `$_ENV`, pas de façade
   `Flight::` dans une vue. Toutes les données viennent du contrôleur.
7. **Liens :** `<?= e($base_url) ?>posts` — `base_url` a toujours un `/`
   final (`Config::baseUrl()`), donc `/` ou `/myapp` se combinent correctement.
8. **CSP :** tout `<script>` ou `<style>` inline ajouté doit porter
   `nonce="<?= e($csp_nonce) ?>"` (voir `SecurityHeadersMiddleware`).
9. **Chemins protégés :** `App\Utils\View` refuse de rendre un template en
   dehors de `app/views/` (résolution par `realpath` + vérification de
   préfixe), équivalent du `flight.views.restrict_to_path` de Flight.
10. **Partiels :** un simple `require`/include manuel du contenu HTML d'un
    autre fichier de vue, ou un helper dédié si le besoin se répète ; pas de
    nouveau mini-moteur.
11. **JSON APIs** n'utilisent pas les vues : `$app->json(...)` directement
    depuis le contrôleur.

## Do not

- Réintroduire Twig, Blade, Latte ou tout autre moteur de templates.
- Mettre des secrets ou des dumps d'environnement dans une vue, même pour
  « déboguer » en local.
- Afficher une variable sans `e()` sous prétexte qu'elle « vient de la base »
  ou qu'elle a déjà été validée ailleurs.
