<h1>Nouveau prêt</h1>
<?php if ($kits === []): ?>
    <p>Aucun kit n'est disponible pour le moment.</p>
<?php else: ?>
    <form method="post" action="/prets" class="carte formulaire">
        <?= champCsrf() ?>
        <label>Kit
            <select name="id_kit" required>
                <option value="">Choisir un kit</option>
                <?php foreach ($kits as $kit): ?>
                    <option value="<?= e($kit->id) ?>" <?= $saisie['id_kit'] === $kit->id ? 'selected' : '' ?>>
                        <?= e($kit->id) ?> · <?= e($kit->modeleVoiture) ?> · v<?= e($kit->versionNumero ?? '?') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Groupe partenaire
            <select name="id_groupe" required>
                <option value="">Choisir un groupe</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= e($g['id_groupe']) ?>" <?= $saisie['id_groupe'] === (string) $g['id_groupe'] ? 'selected' : '' ?>>
                        <?= e($g['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>À rendre le
            <input type="date" name="date_retour_prevue" value="<?= e($saisie['date_retour_prevue']) ?>" min="<?= date('Y-m-d') ?>" required>
        </label>
        <label>État au départ
            <select name="etat_depart" required>
                <?php foreach ($etats as $etat): ?>
                    <option value="<?= e($etat->value) ?>" <?= $saisie['etat_depart'] === $etat->value ? 'selected' : '' ?>><?= e($etat->libelle()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <p class="aide">La version installée sur le kit est enregistrée automatiquement avec le prêt.</p>
        <button type="submit">Enregistrer la sortie</button>
    </form>
<?php endif; ?>
