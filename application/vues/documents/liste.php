<?php use Respawn\Modeles\CategorieDocument; ?>
<h1>Documents</h1>
<p class="aide">Vous voyez les documents ouverts à votre rôle<?= $compte->estPartenaire() ? ' et aux versions autorisées pour votre groupe' : '' ?>.</p>

<?php if ($documents === []): ?>
    <p>Aucun document disponible.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Titre</th><th>Catégorie</th><th>Version</th><th>Ajouté le</th><th>Auteur</th></tr></thead>
        <tbody>
        <?php foreach ($documents as $d): ?>
            <tr>
                <td><a href="/documents/<?= e($d['id_document']) ?>/fichier"><?= e($d['titre']) ?></a></td>
                <td><?= e(CategorieDocument::from($d['categorie'])->libelle()) ?></td>
                <td><?= e($d['version'] ?? 'toutes') ?></td>
                <td><?= dateFr($d['date_ajout']) ?></td>
                <td><?= e($d['auteur']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($peutAjouter): ?>
    <form method="post" action="/documents" enctype="multipart/form-data" class="carte formulaire">
        <?= champCsrf() ?>
        <h2>Ajouter un document</h2>
        <label>Titre <input type="text" name="titre" maxlength="150" required></label>
        <label>Catégorie
            <select name="categorie" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c->value) ?>"><?= e($c->libelle()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Version concernée
            <select name="id_version">
                <option value="">Aucune en particulier</option>
                <?php foreach ($versions as $v): ?>
                    <option value="<?= e($v->id) ?>"><?= e($v->numero) ?> (<?= e($v->statut->libelle()) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Fichier (10 Mo maximum) <input type="file" name="fichier" required></label>
        <fieldset>
            <legend>Qui peut le lire ?</legend>
            <?php foreach ($roles as $r): ?>
                <label class="case"><input type="checkbox" name="roles[]" value="<?= e($r) ?>"> <?= e($r) ?></label>
            <?php endforeach; ?>
            <p class="aide">Sans case cochée : consignes et communication pour tous, notes de correction pour
                développeurs et testeurs, dossiers internes pour le personnel.</p>
        </fieldset>
        <button type="submit">Ajouter</button>
    </form>
<?php endif; ?>
