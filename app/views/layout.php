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
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2048%2048%22%3E%3Ccircle%20cx%3D%2224%22%20cy%3D%2224%22%20r%3D%2224%22%20fill%3D%22%230f766e%22%2F%3E%3Cellipse%20cx%3D%2215%22%20cy%3D%2215%22%20rx%3D%224.2%22%20ry%3D%225.4%22%20fill%3D%22%23fff%22%2F%3E%3Cellipse%20cx%3D%2224%22%20cy%3D%2211%22%20rx%3D%224.6%22%20ry%3D%225.8%22%20fill%3D%22%23fff%22%2F%3E%3Cellipse%20cx%3D%2233%22%20cy%3D%2215%22%20rx%3D%224.2%22%20ry%3D%225.4%22%20fill%3D%22%23fff%22%2F%3E%3Cpath%20d%3D%22M24%2038.35%2022.55%2037.03C17.4%2032.36%2014%2029.28%2014%2025.5%2014%2022.42%2016.42%2020%2019.5%2020c1.74%200%203.41.81%204.5%202.09C25.09%2020.81%2026.76%2020%2028.5%2020c3.08%200%205.5%202.42%205.5%205.5%200%203.78-3.4%206.86-8.55%2011.53Z%22%20fill%3D%22%23fff%22%2F%3E%3C%2Fsvg%3E">
</head>
<body>
    <a class="skip-link" href="#main-content">Aller au contenu</a>

    <div id="connectivity-banner" class="connectivity-banner" role="status" aria-live="polite" hidden
         data-offline-text="<?= e(t('connectivity.offline')) ?>" data-online-text="<?= e(t('connectivity.online')) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.6 17.1a1.5 1.5 0 0 0 1.3 2.25h16.2a1.5 1.5 0 0 0 1.3-2.25L13.7 3.9a1.5 1.5 0 0 0-2.6 0Z"/></svg>
        <span id="connectivity-banner-text"></span>
    </div>

    <header class="site-header">
        <div class="container bar">
            <a class="brand" href="<?= e($base_url) ?>">
                <svg class="brand-mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                    <circle cx="24" cy="24" r="24"/>
                    <ellipse cx="15" cy="15" rx="4.2" ry="5.4"/>
                    <ellipse cx="24" cy="11" rx="4.6" ry="5.8"/>
                    <ellipse cx="33" cy="15" rx="4.2" ry="5.4"/>
                    <path d="M24 38.35 22.55 37.03C17.4 32.36 14 29.28 14 25.5 14 22.42 16.42 20 19.5 20c1.74 0 3.41.81 4.5 2.09C25.09 20.81 26.76 20 28.5 20c3.08 0 5.5 2.42 5.5 5.5 0 3.78-3.4 6.86-8.55 11.53Z"/>
                </svg>
                <span class="brand-text"><?= e($clinic_name) ?></span>
            </a>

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
                    <a class="nav-icon-link" href="<?= e($base_url) ?>profil/preferences" title="<?= e(t('nav.preferences')) ?>" aria-label="<?= e(t('nav.preferences')) ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 13a7.5 7.5 0 0 0 0-2l2-1.5-2-3.5-2.4.7a7.4 7.4 0 0 0-1.7-1l-.4-2.5H9.1l-.4 2.5a7.4 7.4 0 0 0-1.7 1l-2.4-.7-2 3.5 2 1.5a7.5 7.5 0 0 0 0 2l-2 1.5 2 3.5 2.4-.7a7.4 7.4 0 0 0 1.7 1l.4 2.5h5.8l.4-2.5a7.4 7.4 0 0 0 1.7-1l2.4.7 2-3.5Z"/>
                        </svg>
                    </a>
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
                <p class="muted"><?= e(t('home.hero_text')) ?></p>
            </div>
            <div>
                <h3><?= e(t('footer.hours_title')) ?></h3>
                <p class="muted">
                    <?= e(t('footer.hours_mon_fri')) ?><br>
                    <?= e(t('footer.hours_sat')) ?><br>
                    <?= e(t('footer.hours_sun')) ?><br>
                    <em><?= e(t('footer.hours_draft_note')) ?></em>
                </p>
            </div>
            <div>
                <h3><?= e(t('footer.contact_title')) ?></h3>
                <p class="muted">
                    Antananarivo, Madagascar<br>
                    034 00 000 00<br>
                    contact@clinique.mg<br>
                    <em><?= e(t('footer.contact_draft_note')) ?></em>
                </p>
            </div>
        </div>
        <div class="container legal">
            &copy; <?= date('Y') ?> <?= e($clinic_name) ?> — <?= e(t('footer.legal')) ?>
        </div>
    </footer>

    <script src="<?= e($base_url) ?>js/site.js"></script>
</body>
</html>
