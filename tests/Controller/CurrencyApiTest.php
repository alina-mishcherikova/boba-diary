<?php

namespace App\Tests\Controller;

use App\Entity\Currency;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class CurrencyApiTest extends DatabaseWebTestCase
{
    private const COLLECTION = '/api/currencies';

    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;
    private int $currencyId;

    protected function setUp(): void
    {
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $this->databasePath = tempnam(sys_get_temp_dir(), 'currency-api-');
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;
        $this->client = static::createClient();

        $entityManager = static::getEntityManager();
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $currency = (new Currency())->setCode('EUR')->setName('Euro')->setSymbol('€')->setIsActive(true);
        $entityManager->persist($currency);
        $entityManager->flush();
        $this->currencyId = $currency->getId();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        foreach (['previousEnv' => '_ENV', 'previousServer' => '_SERVER'] as $property => $global) {
            if (null === $this->$property) {
                unset($GLOBALS[$global]['DATABASE_URL']);
            } else {
                $GLOBALS[$global]['DATABASE_URL'] = $this->$property;
            }
        }
        unlink($this->databasePath);
    }

    /** @return iterable<string, array{string, int}> */
    public static function writeMethods(): iterable
    {
        yield 'create' => ['POST', 201];
        yield 'replace' => ['PUT', 200];
        yield 'edit' => ['PATCH', 200];
        yield 'delete' => ['DELETE', 204];
    }

    /** @return iterable<string, array{string, ?string, int}> */
    public static function deniedWrites(): iterable
    {
        foreach (self::writeMethods() as [$method]) {
            yield "guest $method" => [$method, null, 401];
            yield "regular user $method" => [$method, 'ROLE_USER', 403];
        }
    }

    #[DataProvider('deniedWrites')]
    public function testNonAdminCannotWriteCurrencies(string $method, ?string $role, int $expectedStatus): void
    {
        if (null !== $role) {
            $this->logInAs($role);
        }
        $this->writeCurrency($method);

        self::assertResponseStatusCodeSame($expectedStatus);
        $this->assertOriginalCurrencyIsUnchanged();
    }

    #[DataProvider('writeMethods')]
    public function testAdminCanWriteCurrencies(string $method, int $successStatus): void
    {
        $this->logInAs('ROLE_ADMIN');
        $this->writeCurrency($method);

        self::assertResponseStatusCodeSame($successStatus);
    }

    public function testGuestCanReadCurrencies(): void
    {
        $headers = ['HTTP_ACCEPT' => 'application/ld+json'];
        $this->client->request('GET', self::COLLECTION, server: $headers);
        self::assertResponseIsSuccessful();
        $collection = self::decodeJsonResponse($this->client->getResponse());
        self::assertSame($this->currencyUrl(), $collection['member'][0]['@id']);

        $this->client->request('GET', $this->currencyUrl(), server: $headers);
        self::assertResponseIsSuccessful();
        $currency = self::decodeJsonResponse($this->client->getResponse());
        self::assertSame('EUR', $currency['code']);
    }

    private function currencyUrl(): string
    {
        return self::COLLECTION.'/'.$this->currencyId;
    }

    private function writeCurrency(string $method): void
    {
        $headers = ['HTTP_ACCEPT' => 'application/ld+json'];
        $payload = null;
        if ('DELETE' !== $method) {
            $headers['CONTENT_TYPE'] = 'PATCH' === $method ? 'application/merge-patch+json' : 'application/ld+json';
            $payload = '{"code":"USD","name":"US Dollar","symbol":"$","isActive":true}';
        }

        $this->client->request($method, 'POST' === $method ? self::COLLECTION : $this->currencyUrl(), server: $headers, content: $payload);
    }

    private function assertOriginalCurrencyIsUnchanged(): void
    {
        $repository = static::getEntityManager()->getRepository(Currency::class);
        self::assertSame(1, $repository->count([]));
        self::assertSame('EUR', $repository->find($this->currencyId)?->getCode());
    }

    private function logInAs(string $role): void
    {
        $user = (new User())
            ->setEmail('currency-api@example.com')
            ->setUsername('currency-api')
            ->setName('Currency API user')
            ->setPassword('unused-in-this-test')
            ->setRoles([$role])
            ->setCreatedAt(new \DateTimeImmutable())
            ->setCguValidatedAt(new \DateTimeImmutable());
        $entityManager = static::getEntityManager();
        $entityManager->persist($user);
        $entityManager->flush();
        $this->client->loginUser($user);
    }
}
