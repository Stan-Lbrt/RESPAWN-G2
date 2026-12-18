<h1><?= $compte->estPartenaire() ? 'Versions autorisées pour votre groupe' : 'Versions du logiciel' ?></h1>

<?php if ($peutGerer): ?>
    <form method="post" action="/versions" class="carte formulaire ligne">
        <?= champCsrf() ?>
        <label>Nouvelle version
            <input type="text" name="numero" placeholder="1.4.0" pattern="\d+\.\d+\.\d+" required>
        </label>
        <label class="large">Description
            <input type="text" name="description" placeholder="Ce qui change pour les joueurs">
        </label>
        <button type="submit">Créer</button>
    </form>
    <p class="aide">Une nouvelle version est d'abord interne. Passez-la en test ou publiez-la pour pouvoir l'autoriser à un groupe.</p>
<?php endif; ?>

<?php if ($versions === []): ?>
    <p>Aucune version.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Version</th><th>Statut</th><th>Publiée le</th><th>Description</th>
                <?php if (!$compte->estPartenaire()): ?><th>Groupes autorisés</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($versions as $v):
            $groupesVersion = $autorisations[$v->id] ?? [];
            $dejaAutorises = array_column($groupesVersion, 'id_groupe');
            $autresGroupes = array_filter($groupes, fn ($g) => !in_array($g['id_groupe'], $dejaAutorises)); ?>
            <tr>
                <td><strong><?= e($v->numero) ?></strong></td>
                <td>
                    <?php if ($peutGerer): ?>
                        <form method="post" action="/versions/<?= e($v->id) ?>/statut" class="en-ligne">
                            <?= champCsrf() ?>
                            <select name="statut">
                                <?php foreach ($statuts as $st): ?>
                                    <option value="<?= e($st->value) ?>" <?= $v->statut === $st ? 'selected' : '' ?>><?= e($st->libelle()) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="petit">OK</button>
                        </form>
                    <?php else: ?>
                        <span class="statut statut-<?= e($v->statut->value) ?>"><?= e($v->statut->libelle()) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= dateFr($v->datePublication) ?></td>
                <td><?= e($v->description) ?></td>
                <?php if (!$compte->estPartenaire()): ?>
                    <td>
                        <?php foreach ($groupesVersion as $g): ?>
                            <span class="etiquette">
                                <?= e($g['nom']) ?>
                                <?php if ($peutGerer): ?>
                                    <form method="post" action="/versions/<?= e($v->id) ?>/autorisations/<?= e($g['id_groupe']) ?>/retirer" class="en-ligne">
                                        <?= champCsrf() ?>
                                        <button type="submit" class="croix" title="Retirer l'autorisation">×</button>
                                    </form>
                                <?php endif; ?>
                            </span>
                        <?php endforeach; ?>
                        <?php if ($peutGerer && $v->statut->autorisable() && $autresGroupes !== []): ?>
                            <form method="post" action="/versions/<?= e($v->id) ?>/autorisations" class="en-ligne">
                                <?= champCsrf() ?>
                                <select name="id_groupe" required>
                                    <option value="">Autoriser un groupe…</option>
                                    <?php foreach ($autresGroupes as $g): ?>
                                        <option value="<?= e($g['id_groupe']) ?>"><?= e($g['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="petit">Ajouter</button>
                            </form>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
