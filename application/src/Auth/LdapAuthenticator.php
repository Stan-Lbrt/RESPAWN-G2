<?php
declare(strict_types=1);

namespace Respawn\Auth;

use Respawn\Modeles\Compte;
use Respawn\Repositories\CompteRepository;

/**
 * Connexion des employés avec leur compte Active Directory (SRV-AD).
 * Le compte doit aussi exister dans la table compte (pour son rôle).
 * Nécessite l'extension php-ldap. Désactivée tant que 'ldap.actif' vaut false.
 * NON TESTÉE : à valider quand le domaine respawn.local existera.
 */
final class LdapAuthenticator implements Authenticator
{
    public function __construct(private array $config, private CompteRepository $comptes)
    {
    }

    public function authentifier(string $adresse, string $mdp): ?Compte
    {
        // Un mot de passe vide ferait une connexion anonyme acceptée par l'AD : on refuse.
        if ($mdp === '' || !function_exists('ldap_connect')) {
            return null;
        }
        if (!str_ends_with(strtolower($adresse), '@' . strtolower($this->config['domaine']))) {
            return null;
        }
        $compte = $this->comptes->parAdresse($adresse);
        if ($compte === null || !$compte->actif || $compte->idEmploye === null) {
            return null;
        }
        $ldap = ldap_connect($this->config['serveur']);
        if ($ldap === false) {
            return null;
        }
        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, 3);
        $ok = @ldap_bind($ldap, $adresse, $mdp);   // bind avec l'UPN : identifiant@respawn.local
        ldap_unbind($ldap);
        return $ok ? $compte : null;
    }
}
