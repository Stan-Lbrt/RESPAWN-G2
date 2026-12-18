<?php use Respawn\Modeles\StatutSignalement; ?>
<?php $s = $signalement; ?>
<h1>Signalement n°<?= e($s->id) ?> : <?= e($s->titre) ?></h1>
<p>
    <span class="statut statut-<?= e($s->statut->value) ?>"><?= e($s->statut->libelle()) ?></span>
    <span class="gravite gravite-<?= e($s->gravite->value) ?>"><?= e($s->gravite->libelle()) ?></span>
    Envoyé le <?= dateFr($s->date, true) ?> par <?= e($s->auteur) ?>
    <?= $s->assigne !== null ? '· confié à ' . e($s->assigne) : '' ?>
</p>

<section class="carte">
    <dl class="fiche">
        <dt>Kit et groupe</dt>
        <dd>
            <?php if (!$compte->estPartenaire()): ?><a href="/kits/<?= e($s->idKit) ?>"><?= e($s->idKit) ?></a><?php else: ?><?= e($s->idKit) ?><?php endif; ?>
            · <?= e($s->groupeNom) ?> · prêt n°<?= e($s->idPret) ?>
        </dd>
        <dt>Version jouée</dt>
        <dd>
            <?= e($s->versionJouee) ?>
            <?php if ($s->versionDifferente()): ?>
                <span class="badge-alerte">Attention : le kit est sorti avec la version <?= e($s->versionPret) ?></span>
            <?php endif; ?>
        </dd>
        <dt>Description</dt>
        <dd><?= nl2br(e($s->description)) ?></dd>
        <dt>Conditions du test</dt>
        <dd><?= $s->conditionsTest !== null ? nl2br(e($s->conditionsTest)) : '<em>non précisées</em>' ?></dd>
    </dl>
</section>

<h2>Suivi</h2>
<?php if ($suivis === []): ?>
    <p>Pas encore de réponse de l'équipe.</p>
<?php else: ?>
    <ol class="suivi">
        <?php foreach ($suivis as $f): ?>
            <li class="<?= $f['visible_partenaire'] ? '' : 'interne' ?>">
                <strong><?= dateFr($f['date_suivi'], true) ?></strong> · <?= e($f['auteur']) ?> ·
                <?= e(StatutSignalement::from($f['nouveau_statut'])->libelle()) ?>
                <?= $f['visible_partenaire'] ? '' : '<span class="aide">(interne)</span>' ?>
                <p><?= nl2br(e($f['commentaire'])) ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php if ($peutSuivre): ?>
    <form method="post" action="/signalements/<?= e($s->id) ?>/suivi" class="carte formulaire">
        <?= champCsrf() ?>
        <h2>Faire avancer le signalement</h2>
        <label>Nouveau statut
            <select name="statut">
                <?php foreach ($statuts as $st): ?>
                    <option value="<?= e($st->value) ?>" <?= $s->statut === $st ? 'selected' : '' ?>><?= e($st->libelle()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Confié à
            <select name="assigne">
                <option value="">Personne</option>
                <?php foreach ($employes as $emp): ?>
                    <option value="<?= e($emp['id_employe']) ?>" <?= $s->idEmployeAssigne === $emp['id_employe'] ? 'selected' : '' ?>>
                        <?= e($emp['nom']) ?> (<?= e($emp['role']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Commentaire
            <textarea name="commentaire" rows="3" required placeholder="Ex. : bug reproduit sur le banc avec la version 1.1.0"></textarea>
        </label>
        <label class="case"><input type="checkbox" name="visible" value="1" checked> Visible par le groupe partenaire</label>
        <button type="submit">Enregistrer</button>
    </form>
<?php endif; ?>
