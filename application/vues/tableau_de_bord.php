<h1>Tableau de bord</h1>

<div class="stats">
    <?php foreach ($stats as $libelle => $valeur): ?>
        <div class="carte stat">
            <span class="valeur"><?= e($valeur) ?></span>
            <span><?= e($libelle) ?></span>
        </div>
    <?php endforeach; ?>
</div>
