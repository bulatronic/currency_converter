<?php

declare(strict_types=1);

namespace App\Tests\E2E\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RateControllerTest extends WebTestCase
{
    /**
     * @throws \JsonException
     */
    public function testListRatesReturnsArray(): void
    {
        $client = RateControllerTest::createClient();
        $client->request(Request::METHOD_GET, '/api/rates');

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
    }

    /**
     * @throws \JsonException
     */
    public function testListRatesWithDateFilter(): void
    {
        $client = RateControllerTest::createClient();
        $client->request(Request::METHOD_GET, '/api/rates?date=2026-02-06');

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
    }

    public function testListRatesWithInvalidDateReturns400(): void
    {
        $client = RateControllerTest::createClient();
        $client->request(Request::METHOD_GET, '/api/rates?date=invalid-date');

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testListRatesWithCurrencyFilter(): void
    {
        $client = RateControllerTest::createClient();
        $client->request(Request::METHOD_GET, '/api/rates?currency=USD');

        self::assertResponseIsSuccessful();
    }
}
