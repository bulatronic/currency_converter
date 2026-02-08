<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;
use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate as DomainExchangeRate;
use App\Infrastructure\Doctrine\Entity\ExchangeRate as ExchangeRateEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ExchangeRateEntity>
 */
class DoctrineExchangeRateRepository extends ServiceEntityRepository implements ExchangeRateRepositoryInterface
{
    private EntityManagerInterface $em;

    public function __construct(ManagerRegistry $registry, EntityManagerInterface $em)
    {
        parent::__construct($registry, ExchangeRateEntity::class);
        $this->em = $em;
    }

    public function findRate(
        CurrencyCode $baseCurrency,
        CurrencyCode $quoteCurrency,
        \DateTimeInterface $date,
    ): ?DomainExchangeRate {
        // ECB курсы: всегда base = EUR или quote = EUR
        // Если base = EUR, ищем quoteCurrency
        if ($baseCurrency->isEuro()) {
            $entity = $this->findByCurrencyAndDate($quoteCurrency->toString(), $date);
            if (null === $entity) {
                return null;
            }

            return $this->toDomain($entity, $baseCurrency, $quoteCurrency);
        }

        // Если quote = EUR, ищем baseCurrency и инвертируем
        if ($quoteCurrency->isEuro()) {
            $entity = $this->findByCurrencyAndDate($baseCurrency->toString(), $date);
            if (null === $entity) {
                return null;
            }

            $rate = DomainExchangeRate::create(
                CurrencyCode::fromString('EUR'),
                $baseCurrency,
                (float) $entity->getRate(),
                \DateTimeImmutable::createFromMutable($entity->getDate())
            );

            return $rate->invert();
        }

        // Для non-EUR пар возвращаем null (кросс-курс обрабатывается в Handler)
        return null;
    }

    public function findRatesByCurrency(
        CurrencyCode $currency,
        \DateTimeInterface $date,
    ): array {
        $qb = $this->createQueryBuilder('e');
        $qb->where('e.currency = :currency')
            ->andWhere('e.date = :date')
            ->setParameter('currency', $currency->toString())
            ->setParameter('date', $date);

        $entities = $qb->getQuery()->getResult();

        return array_map(
            fn ($entity) => $this->toDomain($entity, CurrencyCode::fromString('EUR'), $currency),
            $entities
        );
    }

    public function save(DomainExchangeRate $rate): void
    {
        $entity = new ExchangeRateEntity();
        $entity->setCurrency($rate->quoteCurrency()->toString());
        $entity->setRate((string) $rate->rate());
        $entity->setDate(\DateTime::createFromImmutable($rate->date()));
        $entity->setUpdatedAt(new \DateTimeImmutable());

        $this->em->persist($entity);
        $this->em->flush();
    }

    public function delete(int $id): void
    {
        $entity = $this->find($id);
        if (null !== $entity) {
            $this->em->remove($entity);
            $this->em->flush();
        }
    }

    public function findByFilters(
        ?\DateTimeInterface $date = null,
        ?CurrencyCode $currency = null,
    ): array {
        $qb = $this->createQueryBuilder('e');

        if (null !== $date) {
            $qb->andWhere('e.date = :date')
                ->setParameter('date', $date);
        }

        if (null !== $currency) {
            $qb->andWhere('e.currency = :currency')
                ->setParameter('currency', $currency->toString());
        }

        $entities = $qb->getQuery()->getResult();

        return array_map(
            fn ($entity) => $this->toDomain(
                $entity,
                CurrencyCode::fromString('EUR'),
                CurrencyCode::fromString($entity->getCurrency())
            ),
            $entities
        );
    }

    public function flush(): void
    {
        $this->em->flush();
    }

    /**
     * Находит Entity по валюте и дате.
     */
    private function findByCurrencyAndDate(string $currency, \DateTimeInterface $date): ?ExchangeRateEntity
    {
        $qb = $this->createQueryBuilder('e');
        $qb->where('e.currency = :currency')
            ->andWhere('e.date = :date')
            ->setParameter('currency', $currency)
            ->setParameter('date', $date)
            ->setMaxResults(1);

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Преобразует Entity в Domain VO.
     */
    private function toDomain(
        ExchangeRateEntity $entity,
        CurrencyCode $baseCurrency,
        CurrencyCode $quoteCurrency,
    ): DomainExchangeRate {
        return DomainExchangeRate::create(
            $baseCurrency,
            $quoteCurrency,
            (float) $entity->getRate(),
            \DateTimeImmutable::createFromMutable($entity->getDate())
        );
    }

    /**
     * Индексирует курсы по валюте для batch-импорта.
     *
     * @return array<string, ExchangeRateEntity>
     */
    public function indexByCurrencyAndDate(\DateTimeInterface $date): array
    {
        $qb = $this->createQueryBuilder('e');
        $qb->where('e.date = :date')
            ->setParameter('date', $date);

        $results = $qb->getQuery()->getResult();

        $index = [];
        foreach ($results as $entity) {
            $index[$entity->getCurrency()] = $entity;
        }

        return $index;
    }

    /**
     * Импортирует курсы из внешнего источника (batch-операция).
     *
     * @throws \Throwable
     */
    public function importRates(
        \DateTimeImmutable $date,
        array $items,
        ?callable $onProgress = null,
    ): array {
        $added = 0;
        $updated = 0;

        $existingIndex = $this->indexByCurrencyAndDate($date);
        $dateMutable = \DateTime::createFromImmutable($date);
        $now = new \DateTimeImmutable();
        $total = count($items);

        $this->em->beginTransaction();
        try {
            $batch = 0;
            $current = 0;

            foreach ($items as $item) {
                $entity = $existingIndex[$item['currency']] ?? null;

                if (null !== $entity) {
                    // Обновляем существующий
                    $entity->setRate($item['rate']);
                    $entity->setUpdatedAt($now);
                    $this->em->persist($entity);
                    ++$updated;
                } else {
                    // Создаем новый
                    $newEntity = new ExchangeRateEntity();
                    $newEntity->setCurrency($item['currency']);
                    $newEntity->setRate($item['rate']);
                    $newEntity->setDate($dateMutable);
                    $newEntity->setUpdatedAt($now);
                    $this->em->persist($newEntity);
                    ++$added;
                }

                ++$batch;
                ++$current;

                if (null !== $onProgress) {
                    $onProgress($current, $total);
                }

                if ($batch >= 50) { // BATCH_SIZE
                    $this->em->flush();
                    $batch = 0;
                }
            }

            // Добавляем EUR = 1.0 если его нет
            if (!isset($existingIndex['EUR']) && !$this->hasEurInItems($items)) {
                $eur = new ExchangeRateEntity();
                $eur->setCurrency('EUR');
                $eur->setRate('1.0');
                $eur->setDate($dateMutable);
                $eur->setUpdatedAt($now);
                $this->em->persist($eur);
                ++$added;
            }

            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }

        return ['added' => $added, 'updated' => $updated];
    }

    /**
     * Проверяет наличие EUR в списке импортируемых курсов.
     */
    private function hasEurInItems(array $items): bool
    {
        return array_any($items, fn ($item) => 'EUR' === $item['currency']);
    }
}
