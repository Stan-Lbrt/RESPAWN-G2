<?php
use Respawn\Modeles\EtatAccessoire;
use Respawn\Modeles\Roles;
use Respawn\Modeles\StatutKit;
use Respawn\Modeles\StatutVersion;
?>
<h1>Kit <?= e($kit->id) ?></h1>
<p>
    <?= e($kit->modeleVoiture) ?> · Raspberry <?= e($kit->numeroSerieRpi) ?> ·
    version <?= e($kit->versionNumero ?? 'aucune') ?> ·
    <span class="statut statut-<?= e($kit->statut->value) ?>"><?= e($kit->statut->libelle()) ?></span>
</p>
<?php if ($kit->estDisponible() && in_array($compte->role, Roles::ACCUEIL, true)): ?>
    <p><a class="bouton" href="/prets/nouveau?kit=<?= urlencode($kit->id) ?>">Prêter ce kit</a></p>
<?php endif; ?>

<?php if (in_array($compte->role, Roles::SUIVI, true) && $kit->statut !== StatutKit::Prete): ?>
    <form method="post" action="/kits/<?= e(rawurlencode($kit->id)) ?>/version" class="carte formulaire ligne">
        <?= champCsrf() ?>
        <label>Installer une version
            <select name="id_version" required>
                <?php foreach ($versions as $v): ?>
                    <?php if ($v->statut !== StatutVersion::Retiree): ?>
                        <option value="<?= e($v->id) ?>" <?= $kit->idVersionInstallee === $v->id ? 'selected' : '' ?>>
                            <?= e($v->numero) ?> (<?= e($v->statut->libelle()) ?>)
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Installer</button>
    </form>
<?php endif; ?>

<?php if ($kit->attendRemiseEnService()): $peutRemettre = in_array($compte->role, Roles::ACCUEIL, true); ?>
    <section class="carte remise">
        <h2>Remise en service</h2>
        <?php if ($dernierRendu !== null): ?>
            <p>
                Dernier retour le <?= dateFr($dernierRendu->dateRetour) ?> (prêt n°<?= e($dernierRendu->id) ?>, <?= e($dernierRendu->groupeNom) ?>),
                état général : <?= e($dernierRendu->etatRetour?->libelle()) ?>.
                <?php if ($dernierRendu->remarqueRetour !== null): ?>Remarque : <?= e($dernierRendu->remarqueRetour) ?><?php endif; ?>
            </p>
        <?php else: ?>
            <p>Ce kit n'a encore jamais été rendu après un prêt.</p>
        <?php endif; ?>
        <?php if ($dernierRendu !== null && $problemes === []): ?>
            <p>Aucun accessoire manquant ou abîmé n'a été noté au retour.</p>
        <?php endif; ?>

        <?php if ($peutRemettre): ?>
        <form method="post" action="/kits/<?= e(rawurlencode($kit->id)) ?>/remise-en-service">
            <?= champCsrf() ?>
        <?php endif; ?>
            <?php if ($problemes !== []): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Accessoire à remplacer</th><th>Attendu</th><th>Rendu</th><th>État au retour</th>
                            <?php if ($peutRemettre): ?><th>Remplacé ou réparé</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($problemes as $p): ?>
                        <tr>
                            <td><?= e($p['libelle']) ?></td>
                            <td><?= e($p['attendu']) ?></td>
                            <td><?= e($p['quantite_rendue']) ?></td>
                            <td><?= e(EtatAccessoire::from($p['etat'])->libelle()) ?></td>
                            <?php if ($peutRemettre): ?>
                                <td><input type="checkbox" name="remplace[]" value="<?= e($p['id_accessoire']) ?>"></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php if ($peutRemettre): ?>
            <?php if ($kit->idVersionInstallee === null): ?>
                <p class="aide">Aucune version n'est installée sur ce kit : il faudra en installer une avant de le prêter.</p>
            <?php endif; ?>
            <label class="case"><input type="checkbox" name="verifie" value="1"> Le kit est complet et a été vérifié</label>
            <button type="submit">Remettre le kit en service</button>
        </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<h2>Contenu du kit</h2>
<table>
    <thead><tr><th>Accessoire</th><th>Quantité</th></tr></thead>
    <tbody>
    <?php foreach ($composition as $a): ?>
        <tr><td><?= e($a['libelle']) ?></td><td><?= e($a['quantite']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2>Historique des prêts</h2>
<?php if ($prets === []): ?>
    <p>Ce kit n'a jamais été prêté.</p>
<?php else: ?>
    <table>
        <thead><tr><th>N°</th><th>Groupe</th><th>Version</th><th>Sortie</th><th>Retour</th><th>État au retour</th><th>Remarque</th></tr></thead>
        <tbody>
        <?php foreach ($prets as $p): ?>
            <tr>
                <td><?= e($p->id) ?></td>
                <td><?= e($p->groupeNom) ?></td>
                <td><?= e($p->versionNumero) ?></td>
                <td><?= dateFr($p->dateSortie) ?></td>
                <td><?= $p->estEnCours() ? 'en cours' : dateFr($p->dateRetour) ?></td>
                <td><?= e($p->etatRetour?->libelle()) ?></td>
                <td><?= e($p->remarqueRetour) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
