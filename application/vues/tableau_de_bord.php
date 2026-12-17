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

    <?php if ($aTraiter !== null): ?>
        <h2>Signalements qui vous sont confiés</h2>
        <?php if ($aTraiter === []): ?>
            <p>Aucun signalement ouvert ne vous est confié.</p>
        <?php else: ?>
            <?php $signalements = $aTraiter; require RACINE . '/vues/signalements/_tableau.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
<?php else: ?>
    <h2>Kits prêtés à votre groupe</h2>
    <?php if ($pretsGroupe === []): ?>
        <p>Aucun kit en cours de prêt.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Kit</th><th>Version</th><th>Sorti le</th><th>À rendre le</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pretsGroupe as $p): ?>
                <tr class="<?= $p->estEnRetard() ? 'retard' : '' ?>">
                    <td><?= e($p->idKit) ?></td>
                    <td><?= e($p->versionNumero) ?></td>
                    <td><?= dateFr($p->dateSortie) ?></td>
                    <td><?= dateFr($p->dateRetourPrevue) ?><?= $p->estEnRetard() ? ' (en retard)' : '' ?></td>
                    <td><a href="/signalements/nouveau?pret=<?= e($p->id) ?>">Signaler un problème</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Versions que vous pouvez tester</h2>
    <?php if ($versionsAutorisees === []): ?>
        <p>Aucune version n'est autorisée pour votre groupe pour le moment.</p>
    <?php else: ?>
        <ul class="versions">
            <?php foreach ($versionsAutorisees as $v): ?>
                <li><strong><?= e($v->numero) ?></strong> (<?= e($v->statut->libelle()) ?>) · <?= e($v->description) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>Vos signalements</h2>
    <?php if ($signalementsGroupe === []): ?>
        <p>Votre groupe n'a encore rien signalé.</p>
    <?php else: ?>
        <?php $signalements = $signalementsGroupe; require RACINE . '/vues/signalements/_tableau.php'; ?>
    <?php endif; ?>
<?php endif; ?>
