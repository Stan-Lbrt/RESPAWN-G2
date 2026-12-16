<section class="carte connexion">
    <h1>Connexion</h1>
    <form method="post" action="/connexion">
        <?= champCsrf() ?>
        <label>Adresse
            <input type="email" name="adresse" value="<?= e($adresse) ?>" required autofocus>
        </label>
        <label>Mot de passe
            <input type="password" name="mdp" required>
        </label>
        <button type="submit">Se connecter</button>
    </form>
</section>
