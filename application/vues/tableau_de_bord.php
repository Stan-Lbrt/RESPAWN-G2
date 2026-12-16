<h1>Bonjour <?= e($compte->nomAffiche) ?></h1>

<?php if (isset($stats)): ?>
    <div class="stats">
        <?php foreach ($stats as $libelle => $valeur): ?>
            <div class="carte stat">
                <span class="valeur"><?= e($valeur) ?></span>
                <span><?= e($libelle) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <h2>Kits prêtés à votre groupe</h2>
    <?php if ($pretsGroupe === []): ?>
        <p>Aucun kit en cours de prêt.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Kit</th><th>Version</th><th>Sorti le</th><th>À rendre le</th></tr></thead>
            <tbody>
            <?php foreach ($pretsGroupe as $p): ?>
                <tr class="<?= $p->estEnRetard() ? 'retard' : '' ?>">
                    <td><?= e($p->idKit) ?></td>
                    <td><?= e($p->versionNumero) ?></td>
                    <td><?= dateFr($p->dateSortie) ?></td>
                    <td><?= dateFr($p->dateRetourPrevue) ?><?= $p->estEnRetard() ? ' (en retard)' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>
