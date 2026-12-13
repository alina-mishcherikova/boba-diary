<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\Entity\BubbleTea;
use App\Entity\Currency;
use App\Entity\DrinkLog;
use App\Entity\Report;
use App\Entity\Store;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class DemoFixturesTest extends DatabaseWebTestCase
{
    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'fixtures-test-');
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;

        $this->client = self::createClient();
        $entityManager = self::getEntityManager();
        new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $application = new Application(self::$kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();
        $exitCode = $application->run(new ArrayInput(['command' => 'doctrine:fixtures:load', '--no-interaction' => true]), $output);
        self::assertSame(0, $exitCode, $output->fetch());
        $entityManager->clear();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (['_ENV' => $this->previousEnv, '_SERVER' => $this->previousServer] as $global => $previousValue) {
            if (null === $previousValue) {
                unset($GLOBALS[$global]['DATABASE_URL']);
            } else {
                $GLOBALS[$global]['DATABASE_URL'] = $previousValue;
            }
        }

        unlink($this->databasePath);
    }

    public function testFixturesCreateACompleteDemoCatalog(): void
    {
        $entityManager = self::getEntityManager();

        self::assertSame(3, $entityManager->getRepository(User::class)->count([]));
        self::assertSame(3, $entityManager->getRepository(Currency::class)->count([]));
        self::assertSame(3, $entityManager->getRepository(Store::class)->count([]));
        self::assertSame(4, $entityManager->getRepository(BubbleTea::class)->count([]));
        self::assertSame(6, $entityManager->getRepository(DrinkLog::class)->count([]));
        self::assertSame(1, $entityManager->getRepository(Report::class)->count([]));

        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        self::assertIsString($projectDir);
        $publicDir = $projectDir.'/public';
        self::assertFileExists($publicDir.'/uploads/catalog/demo-taro-milk-tea.png');
        self::assertFileExists($publicDir.'/uploads/catalog/demo-tea-shop.png');
    }

    public function testUserAccountSeesItsDiary(): void
    {
        $this->signIn(AppFixtures::USER_EMAIL);

        $this->client->request('GET', '/diary');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(5, '.tasting-entry');
        self::assertSelectorTextContains('main', 'Best brown sugar so far');
        self::assertSelectorTextNotContains('main', 'House favourite');

        $this->client->request('GET', '/explore');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Pearl Corner');
    }

    public function testOwnerAccountManagesItsStores(): void
    {
        $this->signIn(AppFixtures::OWNER_EMAIL);

        $this->client->request('GET', '/my-locations');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Pearl Corner');
        self::assertSelectorTextContains('main', 'Tapioca Lab');
        self::assertSelectorTextNotContains('main', 'Moon Tea House');
    }

    public function testAdminAccountOpensTheDashboard(): void
    {
        $this->signIn(AppFixtures::ADMIN_EMAIL);

        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
    }

    private function signIn(string $email): void
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->selectButton('Sign in')->form([
            'email' => $email,
            'password' => AppFixtures::PASSWORD,
        ]));
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorNotExists('form.login-form');
    }
}
