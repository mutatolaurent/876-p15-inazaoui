<?php

namespace App\Repository;

use App\Dto\GuestSummary;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * Classe de repository pour l'entité User.
 * Cette classe fournit des méthodes pour interagir avec la base de données pour l'entité User
 * et implémente l'interface PasswordUpgraderInterface pour la mise à jour des mots de passe.
 *
 * @extends ServiceEntityRepository<User>
 *
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    /**
     * Construit un nouveau UserRepository.
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Met à jour le mot de passe d'un utilisateur.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Compte le nombre d'invités (utilisateurs qui ne sont pas des administrateurs).
     *
     * @return int Le nombre d'invités
     */
    public function countGuests(bool $excludeRevoked = false): int
    {
        return (int) $this->createGuestsQueryBuilder($excludeRevoked)
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Retrouve les invités (utilisateurs qui ne sont pas des administrateurs)
     * avec pagination.
     *
     * @return list<User>
     */
    public function findGuests(?int $maxResult = null, int $firstResult = 0, bool $excludeRevoked = false): array
    {
        $queryBuilder = $this->createGuestsQueryBuilder($excludeRevoked)
            ->orderBy('u.id', 'ASC')
            ->setFirstResult($firstResult);

        if (null !== $maxResult) {
            $queryBuilder->setMaxResults($maxResult);
        }

        return $queryBuilder
            ->getQuery()
            ->getResult();
    }

    /**
     * Crée un QueryBuilder pour retrouver les invités (utilisateurs qui ne sont pas des administrateurs).
     *
     * @param bool $excludeRevoked Indique si les invités révoqués doivent être exclus
     *
     * @return QueryBuilder Le QueryBuilder pour retrouver les invités
     */
    private function createGuestsQueryBuilder(bool $excludeRevoked = false): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('u')
            ->andWhere('u.roles IS NULL OR u.roles NOT LIKE :role')
            ->setParameter('role', '%"ROLE_ADMIN"%');

        if ($excludeRevoked) {
            $queryBuilder
                ->andWhere('u.isRevoked = :isRevoked')
                ->setParameter('isRevoked', false);
        }

        return $queryBuilder;
    }

    /**
     * Trouve un utilisateur qui est un administrateur.
     *
     * @return User|null L'utilisateur administrateur trouvé ou null s'il n'existe pas
     */
    public function findOneAdmin(): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%"ROLE_ADMIN"%')
            ->orderBy('u.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Retrouve les résumés des invités (utilisateurs non administrateurs)
     * avec le nombre de médias associés.
     *
     * @param int|null $maxResult      Le nombre maximum de résultats à retourner (optionnel)
     * @param int      $firstResult    L'index du premier résultat à retourner (par défaut 0)
     * @param bool     $excludeRevoked Indique si les invités révoqués doivent être exclus (par défaut false)
     *
     * @return list<GuestSummary>
     */
    public function findGuestSummaries(?int $maxResult = null, int $firstResult = 0, bool $excludeRevoked = false): array
    {
        // Crée un QueryBuilder pour retrouver les invités (utilisateurs qui ne sont pas des administrateurs)
        $qb = $this->createQueryBuilder('u')

            ->select(\sprintf(
                'NEW %s(u.id, u.name, COUNT(m.id))',
                GuestSummary::class
            ))
            ->leftJoin('u.medias', 'm')
            ->andWhere('u.roles IS NULL OR u.roles NOT LIKE :role')
            ->setParameter('role', '%"ROLE_ADMIN"%')
            ->groupBy('u.id', 'u.name')
            ->orderBy('u.id', 'ASC')
            ->setFirstResult($firstResult);

        // Si un nombre maximum de résultats est spécifié, on l'applique au QueryBuilder
        if (null !== $maxResult) {
            $qb->setMaxResults($maxResult);
        }

        // Si les invités révoqués doivent être exclus, on ajoute une condition au QueryBuilder
        if ($excludeRevoked) {
            $qb
                ->andWhere('u.isRevoked = :isRevoked')
                ->setParameter('isRevoked', false);
        }

        // Exécute la requête et retourne les résultats sous forme de liste de GuestSummary
        return $qb->getQuery()->getResult();
    }
    //    /**
    //     * @return User[] Returns an array of User objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?User
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
