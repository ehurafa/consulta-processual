<?php

namespace App\Repository;

use App\Entity\Movimentacao;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Movimentacao>
 */
class MovimentacaoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Movimentacao::class);
    }

    /**
     * @return Movimentacao[]
     */
    public function buscarPorProcessos(array $processoIds): array
    {
        if ([] === $processoIds) {
            return [];
        }

        return $this->createQueryBuilder('m')
            ->innerJoin('m.tipoMovimento', 'tm')
            ->addSelect('tm')
            ->andWhere('IDENTITY(m.processo) IN (:ids)')
            ->setParameter('ids', $processoIds)
            ->orderBy('m.dataMovimentacao', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}