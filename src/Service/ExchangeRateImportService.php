<?php

namespace App\Service;

use App\Entity\ExchangeRate;
use App\Repository\ExchangeRateRepository;
use Doctrine\ORM\EntityManagerInterface;

final class ExchangeRateImportService
{
    private const int BATCH_SIZE = 50;

    public function __construct(
        private readonly EcbRatesFetcher $ecbRatesFetcher,
        private readonly ExchangeRateRepository $repository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Импортирует котировки ECB в БД.
     *
     * @param callable(int $current, int $total): void|null $onProgress Вызывается при обработке каждой записи (для progress bar)
     *
     * @return array{added: int, updated: int, errors: list<string>}
     */
    public function import(?\DateTimeInterface $date = null, bool $dryRun = false, ?callable $onProgress = null): array
    {
        $result = ['added' => 0, 'updated' => 0, 'errors' => []];

        try {
            $data = $this->ecbRatesFetcher->fetch($date);
        } catch (\Throwable $e) {
            $result['errors'][] = $e->getMessage();

            return $result;
        }

        $rateDate = $data['date'];
        $items = $data['items'];
        $total = \count($items);

        if ($dryRun) {
            $result['added'] = $total;
            if (null !== $onProgress) {
                $onProgress($total, $total);
            }

            return $result;
        }

        $existingIndex = $this->repository->indexByCurrencyAndDate($rateDate);
        $dateMutable = \DateTime::createFromImmutable($rateDate);
        $now = new \DateTimeImmutable();

        $this->em->beginTransaction();
        try {
            $batch = 0;
            $current = 0;
            foreach ($items as $item) {
                $entity = $existingIndex[$item->currency] ?? null;
                if (null !== $entity) {
                    $entity->setRate($item->rate);
                    $entity->setUpdatedAt($now);
                    $this->em->persist($entity);
                    ++$result['updated'];
                } else {
                    $newEntity = new ExchangeRate()
                        ->setCurrency($item->currency)
                        ->setRate($item->rate)
                        ->setDate($dateMutable)
                        ->setUpdatedAt($now);
                    $this->em->persist($newEntity);
                    ++$result['added'];
                }
                ++$batch;
                ++$current;
                if (null !== $onProgress) {
                    $onProgress($current, $total);
                }
                if ($batch >= self::BATCH_SIZE) {
                    $this->em->flush();
                    $batch = 0;
                }
            }
            $eurExists = isset($existingIndex['EUR']);
            foreach ($items as $item) {
                if ('EUR' === $item->currency) {
                    $eurExists = true;
                    break;
                }
            }
            if (!$eurExists) {
                $eur = new ExchangeRate()
                    ->setCurrency('EUR')
                    ->setRate('1.0')
                    ->setDate($dateMutable)
                    ->setUpdatedAt($now);
                $this->em->persist($eur);
                ++$result['added'];
            }
            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            $result['errors'][] = $e->getMessage();
        }

        return $result;
    }
}
