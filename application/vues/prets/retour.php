<?php use Respawn\Modeles\EtatAccessoire; ?>
<h1>Retour du prêt n°<?= e($pret->id) ?></h1>
<p>
    Kit <?= e($pret->idKit) ?> · <?= e($pret->groupeNom) ?> · version <?= e($pret->versionNumero) ?> ·
    sorti le <?= dateFr($pret->dateSortie) ?>, à rendre le <?= dateFr($pret->dateRetourPrevue) ?>
</p>

<form method="post" action="/prets/<?= e($pret->id) ?>/retour" class="carte formulaire">
    <?= champCsrf() ?>
    <h2>Contrôle des accessoires</h2>
    <table>
        <thead><tr><th>Accessoire</th><th>Attendu</th><th>Rendu</th><th>État</th></tr></thead>
        <tbody>
        <?php foreach ($composition as $a): $id = (int) $a['id_accessoire']; ?>
            <tr>
                <td><?= e($a['libelle']) ?></td>
                <td><?= e($a['quantite']) ?></td>
                <td><input type="number" name="quantite[<?= $id ?>]" value="<?= e($a['quantite']) ?>" min="0" max="<?= e($a['quantite']) ?>" required></td>
                <td>
                    <select name="etat[<?= $id ?>]">
                        <?php foreach (EtatAccessoire::cases() as $etat): ?>
                            <option value="<?= e($etat->value) ?>"><?= e($etat->libelle()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <label>État général du kit
        <select name="etat_retour" required>
            <option value="">Choisir</option>
            <?php foreach ($etats as $etat): ?>
                <option value="<?= e($etat->value) ?>"><?= e($etat->libelle()) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Remarque
        <textarea name="remarque" rows="3" placeholder="Ex. : rendu dans sa housse, télécommande absente"></textarea>
    </label>
    <p class="aide">S'il manque un accessoire ou s'il est abîmé, le kit passe « en contrôle ». Il pourra être reprêté
        après sa remise en service, depuis sa fiche.</p>
    <button type="submit">Enregistrer le retour</button>
</form>
