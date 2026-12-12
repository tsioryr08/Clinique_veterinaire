<?php
// Valeurs par défaut : seul Auth::view() les fournit systématiquement ;
// les pages qui ne passent pas par lui (ex. démo squelette) restent sûres.
$user = $user ?? null;
$csrf = $csrf ?? '';
$flash = $flash ?? null;
$clinic_name = $clinic_name ?? 'Clinique vétérinaire';
$base_url = $base_url ?? '/';
$csp_nonce = $csp_nonce ?? '';
$locale = $locale ?? \App\Utils\Translator::DEFAULT_LOCALE;
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? $clinic_name) ?></title>
    <link rel="stylesheet" href="<?= e($base_url) ?>css/site.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Aller au contenu</a>

    <div id="connectivity-banner" class="connectivity-banner" role="status" aria-live="polite" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.6 17.1a1.5 1.5 0 0 0 1.3 2.25h16.2a1.5 1.5 0 0 0 1.3-2.25L13.7 3.9a1.5 1.5 0 0 0-2.6 0Z"/></svg>
        <span id="connectivity-banner-text"></span>
    </div>

    <header class="site-header">
        <div class="container bar">
            <a class="brand" href="<?= e($base_url) ?>"><?= e($clinic_name) ?></a>

            <button type="button" class="nav-toggle" aria-controls="site-nav" aria-expanded="false" aria-label="<?= e(t('nav.menu')) ?>">
                <span class="sr-only">Menu</span>
            </button>

            <nav id="site-nav" class="site-nav" aria-label="Navigation principale">
                <a href="<?= e($base_url) ?>"><?= e(t('nav.home')) ?></a>
                <?php if (!$user): ?>
                    <a href="<?= e($base_url) ?>#services"><?= e(t('nav.services')) ?></a>
                    <a href="<?= e($base_url) ?>#apropos"><?= e(t('nav.about')) ?></a>
                <?php endif; ?>
                <?php if ($user && ($user['role'] === 'manager' || $user['role'] === 'admin')): ?>
                    <a href="<?= e($base_url) ?>clients"><?= e(t('nav.clients')) ?></a>
                    <a href="<?= e($base_url) ?>animaux"><?= e(t('nav.animals')) ?></a>
                    <a href="<?= e($base_url) ?>gestion/services"><?= e(t('nav.catalog')) ?></a>
                    <a href="<?= e($base_url) ?>commandes"><?= e(t('nav.orders')) ?></a>
                    <a href="<?= e($base_url) ?>tableau-de-bord"><?= e(t('nav.dashboard')) ?></a>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <a href="<?= e($base_url) ?>admin/comptes"><?= e(t('nav.accounts')) ?></a>
                    <a href="<?= e($base_url) ?>admin/corbeille"><?= e(t('nav.trash')) ?></a>
                    <a href="<?= e($base_url) ?>admin/journal"><?= e(t('nav.journal')) ?></a>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'user'): ?>
                    <a href="<?= e($base_url) ?>animaux"><?= e(t('nav.my_animals')) ?></a>
                    <a href="<?= e($base_url) ?>commandes"><?= e(t('nav.my_appointments')) ?></a>
                <?php endif; ?>
                <?php if ($user): ?>
                    <a href="<?= e($base_url) ?>historique"><?= e(t('nav.history')) ?></a>
                    <a href="<?= e($base_url) ?>profil"><?= e(t('nav.my_profile')) ?></a>
                    <span class="nav-user"><?= e($user['email']) ?> (<?= e($user['role']) ?>)</span>
                    <form class="inline" method="post" action="<?= e($base_url) ?>logout">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="btn-link"><?= e(t('nav.logout')) ?></button>
                    </form>
                <?php else: ?>
                    <a href="<?= e($base_url) ?>login"><?= e(t('nav.login')) ?></a>
                    <a class="btn btn-accent btn-sm" href="<?= e($base_url) ?>rdv"><?= e(t('nav.book_appointment')) ?></a>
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
                <h3><?= e(t('footer.hours_title')) ?></h3>
                <p class="muted">
                    Lundi – Vendredi : 8h – 17h<br>
                    Samedi : 8h – 12h<br>
                    Dimanche : fermé<br>
                    <em>(horaires provisoires, à confirmer)</em>
                </p>
            </div>
            <div>
                <h3><?= e(t('footer.contact_title')) ?></h3>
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
