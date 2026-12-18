<h1>Comptes</h1>
<p class="aide">Quand quelqu'un change d'équipe, changez son rôle. Quand il quitte Respawn, désactivez son compte :
    il ne pourra plus se connecter, mais son historique (prêts, signalements) est conservé.</p>
<table>
    <thead><tr><th>Nom</th><th>Adresse</th><th>Rôle</th><th>Actif</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($comptes as $c): ?>
        <tr class="<?= $c->actif ? '' : 'inactif' ?>">
            <td><?= e($c->nomAffiche) ?></td>
            <td><?= e($c->adresse) ?></td>
            <td colspan="3">
                <form method="post" action="/comptes/<?= e($c->id) ?>" class="en-ligne compte">
                    <?= champCsrf() ?>
                    <select name="role" <?= $c->estPartenaire() ? 'disabled' : '' ?>>
                        <?php foreach ($roles as $r): ?>
                            <?php if (($r === 'partenaire') === $c->estPartenaire()): ?>
                                <option value="<?= e($r) ?>" <?= $c->role === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($c->estPartenaire()): ?><input type="hidden" name="role" value="partenaire"><?php endif; ?>
                    <label class="case"><input type="checkbox" name="actif" value="1" <?= $c->actif ? 'checked' : '' ?>> actif</label>
                    <button type="submit" class="petit" <?= $c->id === $compte->id ? 'disabled title="Votre propre compte"' : '' ?>>Enregistrer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
