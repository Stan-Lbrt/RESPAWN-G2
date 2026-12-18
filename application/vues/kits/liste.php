<h1>Kits</h1>
<table>
    <thead><tr><th>Kit</th><th>Modèle</th><th>N° de série Raspberry</th><th>Version installée</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($kits as $kit): ?>
        <tr>
            <td><a href="/kits/<?= e($kit->id) ?>"><?= e($kit->id) ?></a></td>
            <td><?= e($kit->modeleVoiture) ?></td>
            <td><?= e($kit->numeroSerieRpi) ?></td>
            <td><?= e($kit->versionNumero ?? 'aucune') ?></td>
            <td><span class="statut statut-<?= e($kit->statut->value) ?>"><?= e($kit->statut->libelle()) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
