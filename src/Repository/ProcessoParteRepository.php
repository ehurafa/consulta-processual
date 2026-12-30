<?php

namespace App\Repository;

use App\Entity\ProcessoParte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProcessoParte>
 */
class ProcessoParteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProcessoParte::class);
    }

    /**
     * @return ProcessoParte[]
     */
    public function buscarPorProcessos(array $processoIds): array
    {
        if ([] === $processoIds) {
            return [];
        }

        return $this->createQueryBuilder('pp')
            ->innerJoin('pp.parte', 'pa')
            ->addSelect('pa')
            ->innerJoin('pp.polo', 'po')
            ->addSelect('po')
            ->andWhere('IDENTITY(pp.processo) IN (:ids)')
            ->setParameter('ids', $processoIds)
            ->orderBy('po.descricao', 'ASC')
            ->addOrderBy('pp.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}