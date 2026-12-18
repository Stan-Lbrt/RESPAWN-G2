<h1>Signaler un problème</h1>
<?php if ($prets === []): ?>
    <p>Aucun prêt n'est enregistré : un signalement est toujours lié au kit prêté.</p>
<?php else: ?>
    <form method="post" action="/signalements" class="carte formulaire">
        <?= champCsrf() ?>
        <label>Prêt concerné
            <select name="id_pret" required>
                <option value="">Choisir le kit prêté</option>
                <?php foreach ($prets as $p): ?>
                    <option value="<?= e($p->id) ?>" <?= $saisie['id_pret'] === (string) $p->id ? 'selected' : '' ?>>
                        Prêt n°<?= e($p->id) ?> · <?= e($p->idKit) ?> · <?= e($p->groupeNom) ?> · v<?= e($p->versionNumero) ?>
                        · <?= $p->estEnCours() ? 'en cours' : 'rendu le ' . dateFr($p->dateRetour) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Version réellement jouée
            <select name="id_version">
                <option value="">Celle installée sur le kit au départ</option>
                <?php foreach ($versions as $v): ?>
                    <option value="<?= e($v->id) ?>" <?= $saisie['id_version'] === (string) $v->id ? 'selected' : '' ?>><?= e($v->numero) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <p class="aide">Indiquez la version affichée au démarrage de la voiture si elle est différente de celle du prêt.</p>
        <label>Titre
            <input type="text" name="titre" maxlength="150" value="<?= e($saisie['titre']) ?>" required
                   placeholder="Ex. : la voiture ne s'arrête pas devant les obstacles">
        </label>
        <label>Ce qui se passe
            <textarea name="description" rows="4" required><?= e($saisie['description']) ?></textarea>
        </label>
        <label>Conditions du test
            <textarea name="conditions" rows="2" placeholder="Lieu, nombre de joueurs, sol, lumière, réseau…"><?= e($saisie['conditions']) ?></textarea>
        </label>
        <label>Gravité
            <select name="gravite" required>
                <?php foreach ($gravites as $g): ?>
                    <option value="<?= e($g->value) ?>" <?= $saisie['gravite'] === $g->value ? 'selected' : '' ?>><?= e($g->libelle()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Envoyer le signalement</button>
    </form>
<?php endif; ?>
