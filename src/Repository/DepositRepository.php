<?php

namespace App\Repository;

use App\Entity\Deposit;
use App\Entity\Transaction;
use App\Helper\Paginator\PaginatorOptions;
use App\Helper\Paginator\PaginatorRepoTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use Doctrine\Persistence\ManagerRegistry;

/**
 * DepositRepository.
 *
 * @method Deposit|null find($id, $lockMode = null, $lockVersion = null)
 * @method Deposit|null findOneBy(array<string, mixed> $criteria, ?array<string, string> $orderBy = null)
 * @method Deposit[]    findAll()
 * @method Deposit[]    findBy(array<string, mixed> $criteria, ?array<string, string> $orderBy = null, $limit = null, $offset = null)
 *
 * @extends ServiceEntityRepository<Deposit>
 *
 * @see \App\Tests\Repository\DepositRepositoryTest
 */
class DepositRepository extends ServiceEntityRepository
{
    use PaginatorRepoTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deposit::class);
    }

    public function has(Deposit $deposit): bool
    {
        return (bool) $this->findOneBy(
            [
                'date' => $deposit->getDate(),
                'document' => $deposit->getDocument(),
            ]
        );
    }

    /**
     * @return WindowPage<mixed>
     */
    public function getPaginatedList(PaginatorOptions $options): WindowPage
    {
        // Doctrine loads the inverse one-to-one d.transaction for every deposit, so join it.
        $query = $this->createQueryBuilder('d')
            ->leftJoin('d.transaction', 'dt')
            ->leftJoin('d.entity', 'pm')
            ->addSelect('dt', 'pm')
            ->orderBy('d.'.$options->getOrder(), $options->getSortDirection());

        if ('' !== $options->searchCriteria('amount') && '0' !== $options->searchCriteria('amount')) {
            $query->andWhere('d.amount = :amount')
                ->setParameter(
                    'amount',
                    (float) $options->searchCriteria('amount')
                );
        }

        if ('' !== $options->searchCriteria('document') && '0' !== $options->searchCriteria('document')) {
            $query->andWhere('d.document LIKE :document')
                ->setParameter(
                    'document',
                    '%'.(int) $options->searchCriteria('document')
                    .'%'
                );
        }

        if ('' !== $options->searchCriteria('date_from') && '0' !== $options->searchCriteria('date_from')) {
            $query->andWhere('d.date >= :date_from')
                ->setParameter(
                    'date_from',
                    $options->searchCriteria('date_from')
                );
        }

        if ('' !== $options->searchCriteria('date_to') && '0' !== $options->searchCriteria('date_to')) {
            $query->andWhere('d.date <= :date_to')
                ->setParameter('date_to', $options->searchCriteria('date_to'));
        }

        $query->addSelect(
            '(SELECT t.id FROM '.Transaction::class.' t WHERE t.depId = d.id) AS tr_id'
        );

        $query = $query->getQuery();

        return $this->paginate(
            $query,
            $options->getPage(),
            $options->getLimit()
        );
    }

    /**
     * @return array<array{0: Deposit, tr_id: mixed}>
     */
    public function lookup(int $documentId): array
    {
        /** @var array<array{0: Deposit, tr_id: mixed}> $result */
        $result = $this->createQueryBuilder('d')
            ->where('d.document LIKE :document')
            ->setParameter('document', '%'.$documentId.'%')
            ->addSelect(
                '(SELECT t.id FROM '.Transaction::class.' t WHERE t.depId = d.id) AS tr_id'
            )
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        return $result;
    }

    /**
     * @return Deposit[]
     */
    public function search(int $documentId): array
    {
        /** @var Deposit[] $result */
        $result = $this->createQueryBuilder('d')
            ->leftJoin('d.transaction', 'tr')
            ->andWhere('d.document LIKE :document')
            ->andWhere('tr.id IS NULL')
            ->setParameter('document', '%'.$documentId.'%')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        return $result;
    }
}
