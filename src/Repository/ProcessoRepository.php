<?php

namespace App\Repository;

use App\Entity\Processo;
use App\Entity\ProcessoParte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Processo>
 */
class ProcessoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Processo::class);
    }

    /**
     * @return Processo[]
     */
    public function buscar(
        ?string $numero = null,
        ?string $parte = null,
        ?int $situacaoId = null,
        string $ordem = 'ultima_movimentacao',
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->innerJoin('p.classe', 'c')
            ->addSelect('c')
            ->innerJoin('p.situacao', 's')
            ->addSelect('s');

        if (null !== $numero && '' !== $numero) {
            $qb->andWhere('p.numeroProcesso LIKE :numero')
                ->setParameter('numero', '%'.$numero.'%');
        }

        if (null !== $situacaoId) {
            $qb->andWhere('s.id = :situacaoId')
                ->setParameter('situacaoId', $situacaoId);
        }

        if (null !== $parte && '' !== $parte) {
            $subQuery = $this->getEntityManager()->createQueryBuilder()
                ->select('IDENTITY(pp.processo)')
                ->from(ProcessoParte::class, 'pp')
                ->innerJoin('pp.parte', 'parteFiltro')
                ->where('parteFiltro.nome LIKE :parte');

            $qb->andWhere($qb->expr()->in('p.id', $subQuery->getDQL()))
                ->setParameter('parte', '%'.$parte.'%');
        }

        if ('numero' === $ordem) {
            $qb->orderBy('p.numeroProcesso', 'ASC');
        } else {
            $qb->orderBy('p.dataUltimaMov', 'DESC');
        }

        // desempate, para a ordem ser sempre a mesma
        $qb->addOrderBy('p.id', 'ASC');

        return $qb->getQuery()->getResult();
    }
}