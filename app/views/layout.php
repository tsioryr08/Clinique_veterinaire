<?php
// Valeurs par défaut : seul Auth::view() les fournit systématiquement ;
// les pages qui ne passent pas par lui (ex. démo squelette) restent sûres.
$user = $user ?? null;
$csrf = $csrf ?? '';
$flash = $flash ?? null;
$clinic_name = $clinic_name ?? 'Clinique vétérinaire';
$base_url = $base_url ?? '/';
$csp_nonce = $csp_nonce ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? $clinic_name) ?></title>
    <link rel="stylesheet" href="<?= e($base_url) ?>css/site.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Aller au contenu</a>
    <header class="site-header">
        <div class="container bar">
            <a class="brand" href="<?= e($base_url) ?>"><?= e($clinic_name) ?></a>

            <button type="button" class="nav-toggle" aria-controls="site-nav" aria-expanded="false" aria-label="Ouvrir le menu">
                <span class="sr-only">Menu</span>
            </button>

            <nav id="site-nav" class="site-nav" aria-label="Navigation principale">
                <a href="<?= e($base_url) ?>">Accueil</a>
                <?php if (!$user): ?>
                    <a href="<?= e($base_url) ?>#services">Services</a>
                    <a href="<?= e($base_url) ?>#apropos">À propos</a>
                <?php endif; ?>
                <?php if ($user && ($user['role'] === 'manager' || $user['role'] === 'admin')): ?>
                    <a href="<?= e($base_url) ?>clients">Clients</a>
                    <a href="<?= e($base_url) ?>animaux">Animaux</a>
                    <a href="<?= e($base_url) ?>gestion/services">Catalogue</a>
                    <a href="<?= e($base_url) ?>commandes">Commandes</a>
                    <a href="<?= e($base_url) ?>tableau-de-bord">Tableau de bord</a>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <a href="<?= e($base_url) ?>admin/comptes">Comptes</a>
                    <a href="<?= e($base_url) ?>admin/corbeille">Corbeille</a>
                    <a href="<?= e($base_url) ?>admin/journal">Journal</a>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'user'): ?>
                    <a href="<?= e($base_url) ?>animaux">Mes animaux</a>
                    <a href="<?= e($base_url) ?>commandes">Mes rendez-vous</a>
                <?php endif; ?>
                <?php if ($user): ?>
                    <a href="<?= e($base_url) ?>historique">Historique</a>
                    <a href="<?= e($base_url) ?>profil">Mon profil</a>
                    <span class="nav-user"><?= e($user['email']) ?> (<?= e($user['role']) ?>)</span>
                    <form class="inline" method="post" action="<?= e($base_url) ?>logout">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="btn-link">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e($base_url) ?>login">Connexion</a>
                    <a class="btn btn-accent btn-sm" href="<?= e($base_url) ?>rdv">Prendre rendez-vous</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main id="main-content" class="container">
        <?php if ($flash): ?><div class="flash <?= $flash['type'] === 'ok' ? '' : 'err' ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div>
                <h3><?= e($clinic_name) ?></h3>
                <p class="muted">Des soins attentionnés pour vos compagnons, à Antananarivo.</p>
            </div>
            <div>
                <h3>Horaires</h3>
                <p class="muted">
                    Lundi – Vendredi : 8h – 17h<br>
                    Samedi : 8h – 12h<br>
                    Dimanche : fermé<br>
                    <em>(horaires provisoires, à confirmer)</em>
                </p>
            </div>
            <div>
                <h3>Contact</h3>
                <p class="muted">
                    Antananarivo, Madagascar<br>
                    034 00 000 00<br>
                    contact@clinique.mg<br>
                    <em>(coordonnées provisoires, à confirmer)</em>
                </p>
            </div>
        </div>
        <div class="container legal">
            &copy; <?= date('Y') ?> <?= e($clinic_name) ?> — Projet étudiant ITUniversity.
        </div>
    </footer>

    <script src="<?= e($base_url) ?>js/site.js"></script>
</body>
</html>
