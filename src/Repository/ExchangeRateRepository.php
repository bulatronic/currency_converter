<?php

namespace App\Repository;

use App\Entity\ExchangeRate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ExchangeRate>
 */
class ExchangeRateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExchangeRate::class);
    }

    public function findByCurrencyAndDate(string $currency, \DateTimeInterface $date): ?ExchangeRate
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.currency = :currency')
            ->andWhere('e.date = :date')
            ->setParameter('currency', $currency)
            ->setParameter('date', $date->format('Y-m-d'))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function indexByCurrencyAndDate(\DateTimeInterface $date): array
    {
        $list = $this->createQueryBuilder('e')
            ->andWhere('e.date = :date')
            ->setParameter('date', $date->format('Y-m-d'))
            ->getQuery()
            ->getResult();

        $index = [];
        foreach ($list as $entity) {
            if (null !== $entity->getCurrency()) {
                $index[$entity->getCurrency()] = $entity;
            }
        }

        return $index;
    }

    /**
     * Список котировок с опциональной фильтрацией по дате и валюте.
     *
     * @return ExchangeRate[]
     */
    public function findByFilters(?\DateTimeInterface $date = null, ?string $currency = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->orderBy('e.date', 'DESC')
            ->addOrderBy('e.currency', 'ASC');

        if (null !== $date) {
            $qb->andWhere('e.date = :date')
                ->setParameter('date', $date->format('Y-m-d'));
        }
        if (null !== $currency && '' !== $currency) {
            $qb->andWhere('e.currency = :currency')
                ->setParameter('currency', $currency);
        }

        return $qb->getQuery()->getResult();
    }
}
