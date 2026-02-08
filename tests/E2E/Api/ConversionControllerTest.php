<?php

declare(strict_types=1);

namespace App\Tests\E2E\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ConversionControllerTest extends WebTestCase
{
    /**
     * @throws \JsonException
     */
    public function testConvertSameCurrencyReturnsOneToOne(): void
    {
        $client = ConversionControllerTest::createClient();
        $client->request(
            Request::METHOD_POST,
            '/api/convert',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'from' => 'USD',
                'to' => 'USD',
                'amount' => 100,
                'date' => '2024-01-15',
            ])
        );

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('USD', $data['from']);
        self::assertSame('USD', $data['to']);
        self::assertEquals(100.0, $data['amount']);
        self::assertEquals(100.0, $data['result']);
        self::assertEquals(1.0, $data['rate']);
        self::assertFalse($data['used_cross_rate']);
    }

    /**
     * @throws \JsonException
     */
    public function testConvertWithValidRatesReturnsResult(): void
    {
        $client = static::createClient();
        $client->request(
            Request::METHOD_POST,
            '/api/convert',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'from' => 'EUR',
                'to' => 'USD',
                'amount' => 100,
                'date' => '2026-02-06',
            ])
        );

        if (Response::HTTP_UNPROCESSABLE_ENTITY === $client->getResponse()->getStatusCode()) {
            $this->markTestSkipped('Database has no rates. Run: php bin/console app:import-rates');
        }

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('EUR', $data['from']);
        self::assertSame('USD', $data['to']);
        self::assertSame(100.0, $data['amount']);
        self::assertGreaterThan(0, $data['result']);
        self::assertGreaterThan(0, $data['rate']);
    }

    public function testConvertWithInvalidCurrencyReturns422(): void
    {
        $client = ConversionControllerTest::createClient();
        $client->request(
            Request::METHOD_POST,
            '/api/convert',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'from' => 'XX',
                'to' => 'USD',
                'amount' => 100,
            ])
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testConvertWithNegativeAmountReturns422(): void
    {
        $client = ConversionControllerTest::createClient();
        $client->request(
            Request::METHOD_POST,
            '/api/convert',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'from' => 'USD',
                'to' => 'EUR',
                'amount' => -100,
            ])
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testConvertWithMissingRatesReturns422(): void
    {
        $client = ConversionControllerTest::createClient();
        $client->request(
            Request::METHOD_POST,
            '/api/convert',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'from' => 'XXX',
                'to' => 'YYY',
                'amount' => 100,
                'date' => '1990-01-01',
            ])
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
