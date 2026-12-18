<?php /* Tableau de signalements, réutilisé par la liste et le tableau de bord. Attend $signalements. */ ?>
<table>
    <thead><tr><th>N°</th><th>Date</th><th>Titre</th><th>Kit</th><th>Groupe</th><th>Version jouée</th><th>Gravité</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($signalements as $s): ?>
        <tr>
            <td><a href="/signalements/<?= e($s->id) ?>"><?= e($s->id) ?></a></td>
            <td><?= dateFr($s->date) ?></td>
            <td><a href="/signalements/<?= e($s->id) ?>"><?= e($s->titre) ?></a></td>
            <td><?= e($s->idKit) ?></td>
            <td><?= e($s->groupeNom) ?></td>
            <td><?= e($s->versionJouee) ?><?= $s->versionDifferente() ? ' <span class="badge-alerte">≠ prêt</span>' : '' ?></td>
            <td><span class="gravite gravite-<?= e($s->gravite->value) ?>"><?= e($s->gravite->libelle()) ?></span></td>
            <td><span class="statut statut-<?= e($s->statut->value) ?>"><?= e($s->statut->libelle()) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
