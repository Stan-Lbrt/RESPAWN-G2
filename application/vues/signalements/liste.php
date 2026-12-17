<h1>Signalements</h1>
<p><a class="bouton" href="/signalements/nouveau">Signaler un problème</a></p>

<?php if (!$compte->estPartenaire()): ?>
    <form method="get" action="/signalements" class="filtre">
        <label>Statut
            <select name="statut" onchange="this.form.submit()">
                <option value="">Tous</option>
                <?php foreach ($statuts as $st): ?>
                    <option value="<?= e($st->value) ?>" <?= $filtre === $st ? 'selected' : '' ?>><?= e($st->libelle()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button type="submit">Filtrer</button></noscript>
    </form>
<?php endif; ?>

<?php if ($signalements === []): ?>
    <p>Aucun signalement.</p>
<?php else: ?>
    <?php require RACINE . '/vues/signalements/_tableau.php'; ?>
<?php endif; ?>
