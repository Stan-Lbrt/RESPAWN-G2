<h1>Kit <?= e($kit->id) ?></h1>
<p>
    <?= e($kit->modeleVoiture) ?> · Raspberry <?= e($kit->numeroSerieRpi) ?> ·
    version <?= e($kit->versionNumero ?? 'aucune') ?> ·
    <span class="statut statut-<?= e($kit->statut->value) ?>"><?= e($kit->statut->libelle()) ?></span>
</p>

<h2>Contenu du kit</h2>
<table>
    <thead><tr><th>Accessoire</th><th>Quantité</th></tr></thead>
    <tbody>
    <?php foreach ($composition as $a): ?>
        <tr><td><?= e($a['libelle']) ?></td><td><?= e($a['quantite']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
