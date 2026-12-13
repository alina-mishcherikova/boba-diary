<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\BubbleTea;
use App\Entity\Currency;
use App\Entity\Store;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class FormValidationTest extends DatabaseWebTestCase
{
    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;
    private User $user;
    private int $currencyId;

    protected function setUp(): void
    {
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $this->databasePath = tempnam(sys_get_temp_dir(), 'form-validation-');
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;
        $this->client = self::createClient();
        $manager = self::getEntityManager();
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());
        $this->user = new User()->setEmail('author@example.com')->setUsername('author')->setName('Author')
            ->setPassword('unused')->setCreatedAt(new \DateTimeImmutable())->setCguValidatedAt(new \DateTimeImmutable());
        $currency = new Currency()->setCode('EUR')->setName('Euro')->setSymbol('€')->setIsActive(true);
        $manager->persist($this->user);
        $manager->persist($currency);
        $manager->flush();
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

    /** @return iterable<string, array{string, string, string}> */
    public static function invalidFields(): iterable
    {
        foreach (['name' => 150] as $field => $max) {
            yield "drink blank $field" => ['drink', $field, '   '];
            yield "drink long $field" => ['drink', $field, str_repeat('a', $max + 1)];
        }
        yield 'drink long description' => ['drink', 'description', str_repeat('é', 32768)];
        foreach (['name' => 255, 'address' => 255, 'city' => 255, 'country' => 100, 'postal_code' => 20] as $field => $max) {
            yield "store blank $field" => ['store', $field, '   '];
            yield "store long $field" => ['store', $field, str_repeat('a', $max + 1)];
        }
        foreach (['email' => 180, 'username' => 255, 'name' => 255] as $field => $max) {
            yield "registration blank $field" => ['registration', $field, '   '];
            yield "registration long $field" => ['registration', $field, str_repeat('a', $max + 1)];
        }
        yield 'registration invalid email' => ['registration', 'email', 'invalid-email'];
    }

    #[DataProvider('invalidFields')]
    public function testInvalidFieldsReturnValidationErrors(string $type, string $field, string $value): void
    {
        $url = '/register';
        $button = 'Create account';
        $prefix = 'registration_form';
        $data = [
            'email' => 'new@example.com', 'username' => 'newuser', 'name' => 'New User',
            'plainPassword' => 'password123', 'agreeTerms' => true,
        ];
        if ('drink' === $type) {
            $url = '/bubble/tea';
            $button = 'Save';
            $prefix = 'bubble_tea';
            $data = ['name' => 'Taro milk tea', 'description' => ''];
        } elseif ('store' === $type) {
            $url = '/store';
            $button = 'Save';
            $prefix = 'store';
            $data = [
                'name' => 'Tea shop', 'address' => '10 Rue de Paris', 'city' => 'Paris',
                'country' => 'France', 'postal_code' => '75001', 'currency' => (string) $this->currencyId,
            ];
        }
        if ('registration' !== $type) {
            $this->client->loginUser($this->user);
        }
        $data[$field] = $value;
        $values = [];
        foreach ($data as $name => $entry) {
            $values[$prefix.'['.$name.']'] = $entry;
        }

        $page = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        $this->client->submit($page->selectButton($button)->form($values));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('form li');
        $manager = self::getEntityManager();
        self::assertSame(0, $manager->getRepository(BubbleTea::class)->count([]));
        self::assertSame(0, $manager->getRepository(Store::class)->count([]));
        self::assertSame(1, $manager->getRepository(User::class)->count([]));
    }
}
