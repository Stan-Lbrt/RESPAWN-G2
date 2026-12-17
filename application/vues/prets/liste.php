<h1><?= $compte->estPartenaire() ? 'Nos prêts' : 'Prêts' ?></h1>

<h2>En cours</h2>
<?php if ($enCours === []): ?>
    <p>Aucun prêt en cours.</p>
<?php else: ?>
    <table>
        <thead><tr><th>N°</th><th>Kit</th><th>Groupe</th><th>Version</th><th>Sorti le</th><th>À rendre le</th><th>Remis par</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($enCours as $p): ?>
            <tr class="<?= $p->estEnRetard() ? 'retard' : '' ?>">
                <td><?= e($p->id) ?></td>
                <td><?= e($p->idKit) ?></td>
                <td><?= e($p->groupeNom) ?></td>
                <td><?= e($p->versionNumero) ?></td>
                <td><?= dateFr($p->dateSortie) ?></td>
                <td><?= dateFr($p->dateRetourPrevue) ?><?= $p->estEnRetard() ? ' (en retard)' : '' ?></td>
                <td><?= e($p->remisPar) ?></td>
                <td>
                    <?php if ($peutGerer): ?>
                        <a href="/prets/<?= e($p->id) ?>/retour">Enregistrer le retour</a>
                    <?php else: ?>
                        <a href="/signalements/nouveau?pret=<?= e($p->id) ?>">Signaler un problème</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Rendus récemment</h2>
<?php if ($rendus === []): ?>
    <p>Aucun prêt rendu.</p>
<?php else: ?>
    <table>
        <thead><tr><th>N°</th><th>Kit</th><th>Groupe</th><th>Version</th><th>Rendu le</th><th>État</th><th>Reçu par</th><th>Remarque</th></tr></thead>
        <tbody>
        <?php foreach ($rendus as $p): ?>
            <tr>
                <td><?= e($p->id) ?></td>
                <td><?= e($p->idKit) ?></td>
                <td><?= e($p->groupeNom) ?></td>
                <td><?= e($p->versionNumero) ?></td>
                <td><?= dateFr($p->dateRetour) ?></td>
                <td><?= e($p->etatRetour?->libelle()) ?></td>
                <td><?= e($p->recuPar) ?></td>
                <td><?= e($p->remarqueRetour) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
