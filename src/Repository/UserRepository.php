<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array<string, mixed> $criteria, ?array<string, string> $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array<string, mixed> $criteria, ?array<string, string> $orderBy = null, $limit = null, $offset = null)
 *
 * @extends ServiceEntityRepository<User>
 *
 * @see \App\Tests\Repository\UserRepositoryTest
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * @return User[]
     */
    public function getSortedByStore(): array
    {
        $users = $this->findByWithStores(['role' => 'ROLE_USER', 'isActive' => 1], ['name' => SortDirection::Ascending]);

        usort(
            $users,
            static function (User $a, User $b): int {
                $aId = 0;
                $bId = 0;

                foreach ($a->getStores() as $store) {
                    $aId = $store->getId();
                }

                foreach ($b->getStores() as $store) {
                    $bId = $store->getId();
                }

                return ($aId < $bId) ? -1 : 1;
            }
        );

        return $users;
    }

    /**
     * Like findBy(), but loads the stores of each user in the same query.
     *
     * @param array<string, mixed>         $criteria field name => value
     * @param array<string, SortDirection> $orderBy  field name => direction
     *
     * @return User[]
     */
    public function findByWithStores(array $criteria, array $orderBy = []): array
    {
        $query = $this->createQueryBuilder('u')
            ->leftJoin('u.stores', 's')
            ->addSelect('s');

        foreach ($criteria as $field => $value) {
            $query->andWhere(sprintf('u.%s = :%s', $field, $field))
                ->setParameter($field, $value);
        }

        foreach ($orderBy as $field => $direction) {
            $query->addOrderBy('u.'.$field, $direction);
        }

        /** @var User[] $result */
        $result = $query->getQuery()->getResult();

        return $result;
    }

    /**
     * Find all active users.
     *
     * @return User[]
     */
    public function findActiveUsers(): array
    {
        return $this->findBy(
            [
                'role' => 'ROLE_USER',
                'isActive' => 1,
            ],
            [
                'name' => 'ASC',
            ]
        );
    }
}
