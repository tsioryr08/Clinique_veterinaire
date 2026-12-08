<?php $title = 'Accueil — ' . $clinic_name; ?>

<?php if ($user): ?>
<div class="card">
    <h1>Bonjour <?= e($user['email']) ?></h1>
    <p class="muted">Rôle : <code><?= e($user['role']) ?></code></p>
    <?php if ($user['role'] === 'user'): ?><p><a href="<?= e($base_url) ?>profil">Renseigner mes coordonnées</a></p><?php endif; ?>
    <?php if ($user['role'] === 'manager' || $user['role'] === 'admin'): ?><p><a href="<?= e($base_url) ?>clients">Gérer les clients</a></p><?php endif; ?>
</div>

<?php else: ?>

<section class="hero">
    <div class="hero-inner">
        <h1><?= e($clinic_name) ?></h1>
        <p>Des soins attentionnés pour vos compagnons, à Antananarivo.</p>
        <a class="btn btn-accent" href="<?= e($base_url) ?>rdv">Prendre rendez-vous</a>
    </div>
</section>

<section class="section" id="services">
    <div class="section-head">
        <h2>Nos services</h2>
        <p>Une sélection de soins courants. Chaque fiche détaille ce qui est inclus et le tarif indicatif.</p>
    </div>

    <?php if (empty($services)): ?>
        <p class="empty-state">Aucun service disponible pour le moment.</p>
    <?php else: ?>
        <div class="service-grid">
            <?php foreach ($services as $s): ?>
                <div class="service-card">
                    <a class="card-link" href="<?= e($base_url) ?>services/<?= e($s['slug']) ?>">
                        <img class="thumb" src="<?= e($base_url) ?>img/<?= e($s['image'] ?? 'services/placeholder.jpg') ?>" alt="<?= e($s['name']) ?>">
                        <div class="body">
                            <h3><?= e($s['name']) ?></h3>
                            <p><?= e($s['short_description']) ?></p>
                            <span class="price">À partir de <?= mga((int) $s['price_from']) ?></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section" id="apropos">
    <div class="about-grid">
        <div>
            <h2>À propos de notre clinique</h2>
            <p>Notre équipe de vétérinaires et d'assistants accueille chiens, chats, oiseaux et autres animaux de compagnie. Notre objectif : des soins de qualité, un accueil humain et un suivi clair de la santé de chaque animal.</p>
            <p class="muted">Texte provisoire, à compléter avec le vrai nom, l'historique et les horaires de la clinique.</p>
        </div>
        <img src="<?= e($base_url) ?>img/apropos/equipe.jpg" alt="L'équipe de la clinique vétérinaire avec un chien">
    </div>
</section>

<section class="section">
    <div class="section-head">
        <h2>Pourquoi nous choisir</h2>
    </div>
    <div class="why-grid">
        <div class="why-item">
            <h3>Équipe expérimentée</h3>
            <p class="muted">Des vétérinaires et assistants formés au suivi des chiens, chats et NAC.</p>
        </div>
        <div class="why-item">
            <h3>Suivi personnalisé</h3>
            <p class="muted">Votre dossier et celui de vos animaux sont conservés pour un suivi dans la durée.</p>
        </div>
        <div class="why-item">
            <h3>Prix transparents</h3>
            <p class="muted">Un tarif indicatif affiché pour chaque service, sans mauvaise surprise.</p>
        </div>
        <div class="why-item">
            <h3>Accueil bienveillant</h3>
            <p class="muted">Un cadre rassurant pour votre animal comme pour vous.</p>
        </div>
    </div>
</section>

<section class="section" id="contact">
    <div class="section-head">
        <h2>Contact &amp; horaires</h2>
        <p class="muted">Coordonnées provisoires, à confirmer avant mise en ligne.</p>
    </div>
    <div class="contact-grid">
        <div class="contact-item">
            <h3>Adresse</h3>
            <p>Antananarivo, Madagascar</p>
        </div>
        <div class="contact-item">
            <h3>Téléphone</h3>
            <p>034 00 000 00</p>
        </div>
        <div class="contact-item">
            <h3>Horaires</h3>
            <p>Lun–Ven 8h–17h, Sam 8h–12h</p>
        </div>
    </div>
</section>

<?php endif; ?>
