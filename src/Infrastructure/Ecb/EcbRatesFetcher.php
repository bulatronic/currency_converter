<?php

declare(strict_types=1);

namespace App\Infrastructure\Ecb;

use App\Domain\Currency\Service\ExchangeRatesFetcherInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Сервис для получения курсов валют из ECB (European Central Bank).
 */
final readonly class EcbRatesFetcher implements ExchangeRatesFetcherInterface
{
    private const string URL_DAILY = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';
    private const string URL_HISTORICAL = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-hist.xml';
    private const string ECB_NS = 'http://www.ecb.europa.eu/vocabulary/2002-08-01/eurofxref';

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    /**
     * @throws \RuntimeException
     * @throws TransportExceptionInterface
     */
    public function fetch(?\DateTimeInterface $date = null): array
    {
        $url = null === $date ? self::URL_DAILY : self::URL_HISTORICAL;
        $response = $this->httpClient->request('GET', $url);

        if (200 !== $response->getStatusCode()) {
            throw new \RuntimeException(sprintf('ECB returned status code %d for %s', $response->getStatusCode(), $url));
        }

        $content = $response->getContent();
        if ('' === $content) {
            throw new \RuntimeException('Empty response from ECB.');
        }

        return $this->parse($content, $date);
    }

    /**
     * @return array{date: \DateTimeImmutable, items: array<int, EcbRateItem>}
     */
    private function parse(string $xmlContent, ?\DateTimeInterface $requestedDate): array
    {
        $useInternalErrors = libxml_use_internal_errors(true);
        try {
            $xml = new \SimpleXMLElement($xmlContent);
        } catch (\Exception $e) {
            libxml_use_internal_errors($useInternalErrors);
            throw new \RuntimeException('Failed to parse ECB XML: '.$e->getMessage(), 0, $e);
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
            throw new \RuntimeException('Cube structure not found in ECB XML.');
        }

        $dayCubes = $outerCube->children(self::ECB_NS)->Cube ?? $outerCube->Cube;
        if (null === $dayCubes) {
            throw new \RuntimeException('Cube with date not found in ECB XML.');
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
            $message = $requestedDate
                ? sprintf('No data found in historical ECB XML for date %s.', $requestedDate->format('Y-m-d'))
                : 'No date found in ECB XML.';
            throw new \RuntimeException($message);
        }

        return [
            'date' => $parsedDate,
            'items' => $items,
        ];
    }
}
