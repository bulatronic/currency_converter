<?php

namespace App\Service;

use App\DTO\EcbRateItem;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class EcbRatesFetcher
{
    private const string URL_DAILY = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';
    private const string URL_HISTORICAL = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-hist.xml';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    /**
     * Загружает котировки ECB.
     *
     * @return array{date: \DateTimeImmutable, items: EcbRateItem[]}
     *
     * @throws \Exception                  Ошибка сети или парсинга
     * @throws TransportExceptionInterface
     */
    public function fetch(?\DateTimeInterface $date = null): array
    {
        $url = null === $date ? self::URL_DAILY : self::URL_HISTORICAL;
        $response = $this->httpClient->request('GET', $url);

        if (200 !== $response->getStatusCode()) {
            throw new \RuntimeException(sprintf('ECB вернул код %d для %s', $response->getStatusCode(), $url));
        }

        $content = $response->getContent();
        if ('' === $content) {
            throw new \RuntimeException('Пустой ответ от ECB.');
        }

        return $this->parse($content, $date);
    }

    private const string ECB_NS = 'http://www.ecb.europa.eu/vocabulary/2002-08-01/eurofxref';

    /**
     * @return array{date: \DateTimeImmutable, items: EcbRateItem[]}
     */
    private function parse(string $xmlContent, ?\DateTimeInterface $requestedDate): array
    {
        $useInternalErrors = libxml_use_internal_errors(true);
        try {
            $xml = new \SimpleXMLElement($xmlContent);
        } catch (\Exception $e) {
            libxml_use_internal_errors($useInternalErrors);
            throw new \RuntimeException('Не удалось разобрать XML ECB: '.$e->getMessage(), 0, $e);
        }
        libxml_clear_errors();
        libxml_use_internal_errors($useInternalErrors);

        $items = [];
        $parsedDate = null;

        $root = $xml->children(self::ECB_NS);
        if (0 === $root->count()) {
            $root = $xml->children();
        }
        $outerCube = $root->Cube ?? $xml->Cube ?? null;
        if (null === $outerCube) {
            throw new \RuntimeException('В XML ECB не найдена структура Cube.');
        }

        $dayCubes = $outerCube->children(self::ECB_NS)->Cube ?? $outerCube->Cube;
        if (null === $dayCubes) {
            throw new \RuntimeException('В XML ECB не найдена структура Cube с датой.');
        }
        foreach ($dayCubes as $dayCube) {
            $attrs = $dayCube->attributes();
            $time = (string) ($attrs['time'] ?? '');
            if ('' === $time) {
                continue;
            }
            $dayDate = \DateTimeImmutable::createFromFormat('Y-m-d', $time);
            if (false === $dayDate) {
                continue;
            }
            if (null !== $requestedDate && $dayDate->format('Y-m-d') !== $requestedDate->format('Y-m-d')) {
                continue;
            }
            $parsedDate = $dayDate;
            $rateCubes = $dayCube->children(self::ECB_NS)->Cube ?? $dayCube->Cube;
            if (null !== $rateCubes) {
                foreach ($rateCubes as $rateCube) {
                    $rateAttrs = $rateCube->attributes();
                    $currency = (string) ($rateAttrs['currency'] ?? '');
                    $rate = (string) ($rateAttrs['rate'] ?? '');
                    if ('' !== $currency && '' !== $rate && is_numeric($rate)) {
                        $items[] = new EcbRateItem($currency, $rate);
                    }
                }
            }
            if (null !== $requestedDate) {
                break;
            }
        }

        if (null === $parsedDate) {
            throw new \RuntimeException($requestedDate ? sprintf('В историческом XML ECB нет данных за дату %s.', $requestedDate->format('Y-m-d')) : 'В XML ECB не найдена дата котировок.');
        }

        return [
            'date' => $parsedDate,
            'items' => $items,
        ];
    }
}
