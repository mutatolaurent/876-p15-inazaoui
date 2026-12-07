<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Vérifie l'état de l'utilisateur avant et après l'authentification.
 * Pour déterminer si un utilisateur a été révoqué, et lui refuser l'accès si c'est le cas.
 */
final class UserChecker implements UserCheckerInterface
{
    private const REVOKED_ACCESS_MESSAGE = 'Votre accès a été révoqué, contactez l\'administrateur du site.';

    /**
     * Vérifie l'état de l'utilisateur avant l'authentification.
     *
     * @param UserInterface $user L'utilisateur à vérifier
     *
     * @throws CustomUserMessageAccountStatusException Si l'utilisateur a été révoqué
     */
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        // Vérifie si l'utilisateur a été révoqué avant l'authentification
        // Si l'utilisateur est révoqué, une exception est levée avec un message personnalisé
        // Cette exception est interceptée par le système de sécurité de Symfony et affichée à l'utilisateur
        if ($user->isRevoked()) {
            throw new CustomUserMessageAccountStatusException(self::REVOKED_ACCESS_MESSAGE);
        }
    }

    /**
     * Vérifie l'état de l'utilisateur après l'authentification.
     *
     * @param UserInterface       $user  L'utilisateur à vérifier
     * @param TokenInterface|null $token Le token d'authentification (optionnel)
     *
     * @throws CustomUserMessageAccountStatusException Si l'utilisateur a été révoqué
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof User) {
            return;
        }

        // Vérifie si l'utilisateur a été révoqué après l'authentification
        if ($user->isRevoked()) {
            throw new CustomUserMessageAccountStatusException(self::REVOKED_ACCESS_MESSAGE);
        }
    }
}
