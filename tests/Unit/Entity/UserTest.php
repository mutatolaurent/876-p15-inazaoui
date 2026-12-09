<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Media;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;

/**
 * Classe de test unitaire pour l'entité User.
 * Cette classe teste les fonctionnalités de base de l'entité User, telles que les rôles, les relations avec Media, et les getters et setters.
 */
final class UserTest extends TestCase
{
    /**
     * Teste que la méthode getRoles() inclut toujours 'ROLE_USER' et ne contient pas de doublons.
     */
    public function testGetRolesAlwaysIncludesRoleUserWithoutDuplicates(): void
    {
        $user = new User();
        $this->assertSame(['ROLE_USER'], $user->getRoles());

        $user->setRoles(['ROLE_ADMIN', 'ROLE_USER', 'ROLE_ADMIN']);
        $roles = $user->getRoles();

        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_ADMIN', $roles);
        $this->assertSame(array_values(array_unique($roles)), $roles);
    }

    /**
     * Teste que la méthode setRoles() remplace correctement les rôles existants.
     */
    public function testSetAdminAddsAndRemovesRoleAdminWhilePreservingOtherRoles(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_EDITOR']);

        $this->assertFalse($user->isAdmin());

        $user->setAdmin(true);
        $this->assertTrue($user->isAdmin());
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertContains('ROLE_EDITOR', $user->getRoles());

        $user->setAdmin(false);
        $this->assertFalse($user->isAdmin());
        $this->assertNotContains('ROLE_ADMIN', $user->getRoles());
        $this->assertContains('ROLE_EDITOR', $user->getRoles());
    }

    /**
     * Teste que la méthode getUserIdentifier() retourne l'adresse email de l'utilisateur.
     */
    public function testGetUserIdentifierReturnsEmail(): void
    {
        $user = new User();
        $user->setEmail('invite@exemple.fr');

        $this->assertSame('invite@exemple.fr', $user->getUserIdentifier());
    }

    /**
     * Teste que la méthode __serialize() hache le mot de passe au lieu de l'exposer en clair.
     */
    public function testSerializeHashesPasswordInsteadOfExposingPlainHash(): void
    {
        $user = new User();
        $plainOrHashedSecret = '$2y$13$exempleDeHashMotDePasse';
        $user->setPassword($plainOrHashedSecret);

        // Appelle la méthode __serialize() pour obtenir le tableau sérialisé
        $serialized = $user->__serialize();

        // Clé interne générée par PHP lors du cast (array) pour une propriété privée de User
        // Reproduit le préfixe "\0Classe\0propriété" utilisé par PHP pour les propriétés privées lors d'un cast (array)
        $passwordKey = "\0".User::class."\0password";

        // Vérifie que la clé du mot de passe est présente dans le tableau sérialisé
        $this->assertArrayHasKey($passwordKey, $serialized);

        // Vérifie que le mot de passe est haché et non exposé en clair
        $this->assertSame(hash('crc32c', $plainOrHashedSecret), $serialized[$passwordKey]);

        // Vérifie que le mot de passe n'est pas exposé en clair
        $this->assertNotSame($plainOrHashedSecret, $serialized[$passwordKey]);
    }

    /**
     * Teste que la méthode isRevoked() retourne false par défaut et peut être modifiée.
     */
    public function testGetMediasReturnsEmptyCollectionByDefault(): void
    {
        $user = new User();

        // Vérifie que la collection de médias est initialisée et vide par défaut
        $this->assertInstanceOf(Collection::class, $user->getMedias());
        $this->assertTrue($user->getMedias()->isEmpty());
        $this->assertCount(0, $user->getMedias());
    }

    /**
     * Teste que la méthode setMedias() remplace correctement la collection de médias.
     */
    public function testSetMediasReplacesCollection(): void
    {
        // Crée un utilisateur et deux médias pour tester la relation
        $user = new User();
        $media1 = new Media();
        $media2 = new Media();

        // Crée une collection de médias et l'associe à l'utilisateur
        /** @var Collection<int, Media> $medias */
        $medias = new ArrayCollection([$media1, $media2]);
        $user->setMedias($medias);

        // Vérifie que la collection de médias contient les deux médias ajoutés
        $this->assertCount(2, $user->getMedias());
        $this->assertTrue($user->getMedias()->contains($media1));
        $this->assertTrue($user->getMedias()->contains($media2));

        // Crée un nouveau média pour remplacer la collection existante
        /** @var Collection<int, Media> $replacement */
        $replacement = new ArrayCollection([$media2]);
        $user->setMedias($replacement);

        // Vérifie que la collection de médias contient uniquement le média remplacé
        $this->assertCount(1, $user->getMedias());
        $this->assertFalse($user->getMedias()->contains($media1));
        $this->assertTrue($user->getMedias()->contains($media2));
    }

    /**
     * Teste que deux instances de User ne partagent pas la même collection de médias.
     */
    public function testTwoUsersDoNotShareMediasCollection(): void
    {
        // Crée deux instances de User
        $userA = new User();
        $userB = new User();

        // Crée une collection de médias pour le premier utilisateur
        /** @var Collection<int, Media> $medias */
        $medias = new ArrayCollection([new Media()]);
        $userA->setMedias($medias);

        // Vérifie que le premier utilisateur a la collection de médias
        $this->assertCount(1, $userA->getMedias());

        // Vérifie que le deuxième utilisateur n'a pas de médias
        $this->assertTrue($userB->getMedias()->isEmpty());
    }

    /**
     * Teste les getters et setters pour les propriétés name et description.
     */
    public function testNameAndDescriptionGettersAndSetters(): void
    {
        $user = new User();

        // Définit les valeurs pour name et description
        $user->setName('Laurent');
        $user->setDescription('Photographe invité');

        // Vérifie que les valeurs sont correctement définies et récupérées
        self::assertSame('Laurent', $user->getName());
        self::assertSame('Photographe invité', $user->getDescription());

        // Définit les valeurs à null
        $user->setName(null);
        $user->setDescription(null);

        // Vérifie que les valeurs sont correctement définies à null
        self::assertNull($user->getName());
        self::assertNull($user->getDescription());
    }

    /**
     * Teste les méthodes isRevoked() et setIsRevoked().
     */
    public function testIsRevokedAndSetIsRevoked(): void
    {
        $user = new User();

        // Vérifie que l'utilisateur n'est pas révoqué par défaut
        self::assertFalse($user->isRevoked());

        // Définit l'utilisateur comme révoqué
        $returned = $user->setIsRevoked(true);

        // Vérifie que la méthode setIsRevoked() retourne l'instance de User
        self::assertSame($user, $returned);
        self::assertTrue($user->isRevoked());

        // Définit l'utilisateur comme non révoqué
        $user->setIsRevoked(false);
        self::assertFalse($user->isRevoked());
    }

    /**
     * Teste les getters et setters pour la propriété password.
     */
    #[IgnoreDeprecations]
    public function testPasswordGetterAndSetterAndEraseCredentials(): void
    {
        $user = new User();
        $hash = '$2y$13$nouveauHashDeTest';

        $returned = $user->setPassword($hash);
        self::assertSame($user, $returned);
        self::assertSame($hash, $user->getPassword());

        $user->eraseCredentials();
        self::assertSame($hash, $user->getPassword());

        $user->setPassword(null);
        self::assertNull($user->getPassword());
    }
}
