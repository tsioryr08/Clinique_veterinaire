<?php $title = 'Stock de la pharmacie'; ?>

<div class="card">
    <h1>Stock de la pharmacie</h1>
    <p class="muted">
        Suivi de stock réservé aux articles physiques de la catégorie « Pharmacie et alimentation »
        (médicaments, antiparasitaires, croquettes, accessoires). Le reste du catalogue, ce sont des
        prestations (consultation, toilettage...) : aucune notion de stock ne s'y applique.
        Seuil de stock bas : <?= (int) $threshold ?> unités ou moins.
    </p>

    <p>
        <a class="btn btn-outline" href="<?= e($base_url) ?>gestion/pharmacie">Tous les articles</a>
        <a class="btn btn-outline" href="<?= e($base_url) ?>gestion/pharmacie?filtre=bas">Stock bas uniquement</a>
    </p>

    <?php if (empty($articles)): ?>
        <div class="empty-state">
            <p><?= $onlyLow ? 'Aucun article en stock bas pour le moment.' : 'Aucun article enregistré.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Article</th><th>Catégorie</th><th>Stock</th><th>État</th></tr></thead>
            <tbody>
            <?php foreach ($articles as $article): ?>
                <?php $low = (int) $article['stock_quantity'] <= $threshold; ?>
                <tr>
                    <td><?= e($article['label']) ?></td>
                    <td><?= e($article['service_name']) ?></td>
                    <td><?= (int) $article['stock_quantity'] ?></td>
                    <td>
                        <?php if ($low): ?>
                            <span class="stock-flag stock-flag-low">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.6 17.1a1.5 1.5 0 0 0 1.3 2.25h16.2a1.5 1.5 0 0 0 1.3-2.25L13.7 3.9a1.5 1.5 0 0 0-2.6 0Z"/></svg>
                                Stock bas
                            </span>
                        <?php else: ?>
                            <span class="stock-flag">Stock suffisant</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
