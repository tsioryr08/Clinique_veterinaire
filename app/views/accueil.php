<?php $title = t('home.title') . ' — ' . $clinic_name; ?>

<?php if ($user): ?>
<div class="card">
    <h1><?= e(t('home.greeting')) ?> <?= e($user['email']) ?></h1>
    <p class="muted"><?= e(t('home.role_label')) ?> <code><?= e($user['role']) ?></code></p>
    <?php if ($user['role'] === 'user'): ?><p><a href="<?= e($base_url) ?>profil"><?= e(t('home.fill_my_details')) ?></a></p><?php endif; ?>
    <?php if ($user['role'] === 'manager' || $user['role'] === 'admin'): ?><p><a href="<?= e($base_url) ?>clients"><?= e(t('home.manage_customers')) ?></a></p><?php endif; ?>
</div>

<?php else: ?>

<section class="hero">
    <div class="hero-inner">
        <h1><?= e($clinic_name) ?></h1>
        <p><?= e(t('home.hero_text')) ?></p>
        <a class="btn btn-accent" href="<?= e($base_url) ?>rdv"><?= e(t('booking.rdv_title')) ?></a>
    </div>
</section>

<?php endif; ?>

<section class="section" id="services">
    <div class="section-head">
        <h2><?= e(t('home.services_title')) ?></h2>
        <p><?= e(t('home.services_intro')) ?></p>
    </div>

    <?php if (!empty($categories)): ?>
        <form class="catalog-filters" method="get" action="<?= e($base_url) ?>">
            <label for="service-category"><?= e(t('common.field_category')) ?></label>
            <select id="service-category" name="category">
                <option value=""><?= e(t('orders.category_all')) ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['slug']) ?>" <?= $selectedCategory === $category['slug'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit"><?= e(t('common.filter')) ?></button>
            <?php if ($selectedCategory !== ''): ?><a href="<?= e($base_url) ?>#services"><?= e(t('home.clear_filter')) ?></a><?php endif; ?>
        </form>
    <?php endif; ?>

    <?php if (empty($services)): ?>
        <p class="empty-state"><?= e(t('home.no_match')) ?></p>
    <?php else: ?>
        <div class="service-grid">
            <?php foreach ($services as $s): ?>
                <div class="service-card">
                    <a class="card-link" href="<?= e($base_url) ?>services/<?= e($s['slug']) ?>">
                        <?php if (!empty($s['image'])): ?>
                            <img class="thumb" src="<?= e($base_url) ?>img/<?= e($s['image']) ?>" alt="<?= e($s['name']) ?>, service de la clinique" loading="lazy" width="400" height="300">
                        <?php else: ?>
                            <div class="img-placeholder" role="img" aria-label="<?= e($s['name']) ?> <?= e(t('home.service_photo_missing')) ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M3 17l5-5 4 4 3-3 6 6"/></svg>
                            </div>
                        <?php endif; ?>
                        <div class="body">
                            <h3><?= e($s['name']) ?></h3>
                            <?php if (!empty($s['category_name'])): ?><span class="muted"><?= e($s['category_name']) ?></span><?php endif; ?>
                            <p><?= e($s['short_description']) ?></p>
                            <?php if (!empty($s['duration_minutes'])): ?><span class="muted"><?= (int) $s['duration_minutes'] ?> <?= e(t('home.duration_approx')) ?></span><?php endif; ?>
                            <span class="price"><?= e(t('common.price_from')) ?> <?= mga((int) $s['price_from']) ?></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if (!$user): ?>

<section class="section" id="apropos">
    <div class="about-grid">
        <div>
            <h2><?= e(t('home.about_title')) ?></h2>
            <p><?= e(t('home.about_text')) ?></p>
            <p class="muted"><?= e(t('home.about_draft_note')) ?></p>
        </div>
        <?php if (is_file(__DIR__ . '/../../public/img/apropos/equipe.jpg')): ?>
            <img src="<?= e($base_url) ?>img/apropos/equipe.jpg" alt="<?= e(t('home.team_photo_alt')) ?>" loading="lazy">
        <?php else: ?>
            <div class="img-placeholder" role="img" aria-label="<?= e(t('home.team_photo_missing')) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M4 20c0-3.5 3.5-6 8-6s8 2.5 8 6"/></svg>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <h2><?= e(t('home.why_title')) ?></h2>
    </div>
    <div class="why-grid">
        <div class="why-item">
            <h3><?= e(t('home.why_team_title')) ?></h3>
            <p class="muted"><?= e(t('home.why_team_text')) ?></p>
        </div>
        <div class="why-item">
            <h3><?= e(t('home.why_followup_title')) ?></h3>
            <p class="muted"><?= e(t('home.why_followup_text')) ?></p>
        </div>
        <div class="why-item">
            <h3><?= e(t('home.why_price_title')) ?></h3>
            <p class="muted"><?= e(t('home.why_price_text')) ?></p>
        </div>
        <div class="why-item">
            <h3><?= e(t('home.why_welcome_title')) ?></h3>
            <p class="muted"><?= e(t('home.why_welcome_text')) ?></p>
        </div>
    </div>
</section>

<section class="section" id="contact">
    <div class="section-head">
        <h2><?= t('home.contact_title') ?></h2>
        <p class="muted"><?= e(t('home.contact_draft_note')) ?></p>
    </div>
    <div class="contact-grid">
        <div class="contact-item">
            <h3><?= e(t('home.address_label')) ?></h3>
            <p>Antananarivo, Madagascar</p>
        </div>
        <div class="contact-item">
            <h3><?= e(t('home.phone_label')) ?></h3>
            <p>034 00 000 00</p>
        </div>
        <div class="contact-item">
            <h3><?= e(t('home.hours_label')) ?></h3>
            <p><?= e(t('home.hours_short')) ?></p>
        </div>
    </div>
</section>

<?php endif; ?>
