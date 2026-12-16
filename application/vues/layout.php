<?php use Respawn\Modeles\Roles; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Respawn</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="entete">
    <a class="logo" href="/">Respawn</a>
    <?php if ($compte !== null): ?>
        <nav>
            <a href="/">Tableau de bord</a>
            <?php if (in_array($compte->role, Roles::PERSONNEL, true)): ?>
                <a href="/kits">Kits</a>
            <?php endif; ?>
            <a href="/prets"><?= $compte->estPartenaire() ? 'Nos prêts' : 'Prêts' ?></a>
            <?php if (in_array($compte->role, Roles::ACCUEIL, true)): ?>
                <a href="/prets/nouveau">Nouveau prêt</a>
            <?php endif; ?>
        </nav>
        <div class="utilisateur">
            <span><?= e($compte->nomAffiche) ?> · <?= e($compte->role) ?></span>
            <form method="post" action="/deconnexion">
                <?= champCsrf() ?>
                <button type="submit" class="lien">Déconnexion</button>
            </form>
        </div>
    <?php endif; ?>
</header>
<main>
    <?php if ($flash !== null): ?>
        <p class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
    <?php endif; ?>
    <?= $contenu ?>
</main>
</body>
</html>
