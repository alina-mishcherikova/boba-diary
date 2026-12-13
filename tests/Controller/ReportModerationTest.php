<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\BubbleTea;
use App\Entity\Report;
use App\Entity\Store;
use App\Entity\User;
use App\Enum\ReportReason;
use App\Enum\ReportStatus;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class ReportModerationTest extends DatabaseWebTestCase
{
    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;
    private User $admin;
    private User $reporter;

    protected function setUp(): void
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'moderation-test-');
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;

        $this->client = self::createClient();
        $entityManager = self::getEntityManager();
        new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $this->admin = $this->createUser('admin@example.com', 'admin', ['ROLE_ADMIN']);
        $this->reporter = $this->createUser('reporter@example.com', 'reporter', []);
        $entityManager->flush();
        $this->client->loginUser($this->admin);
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

    public function testAcceptedStoreReportDeactivatesTheStore(): void
    {
        $store = $this->createStore('Closed shop');
        $report = $this->createReport()->setStore($store);
        self::getEntityManager()->flush();

        $this->review($report, ReportStatus::Accepted);

        $store = $this->reload(Store::class, $store->getId());
        self::assertNotNull($store->getInactivatedAt());
        $this->assertReviewedByAdmin($report, ReportStatus::Accepted);

        $this->client->loginUser($this->reporter);
        $this->client->request('GET', '/explore/stores/'.$store->getId());
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/explore');
        self::assertSelectorTextNotContains('main', 'Closed shop');
    }

    public function testAcceptedDrinkReportDeactivatesTheDrink(): void
    {
        $drink = $this->createDrink('Duplicate tea');
        $report = $this->createReport()->setBubbleTea($drink);
        self::getEntityManager()->flush();

        $this->review($report, ReportStatus::Accepted);

        self::assertNotNull($this->reload(BubbleTea::class, $drink->getId())->getInactivatedAt());
        $this->assertReviewedByAdmin($report, ReportStatus::Accepted);
    }

    public function testRejectedReportKeepsTheStoreActive(): void
    {
        $store = $this->createStore('Open shop');
        $report = $this->createReport()->setStore($store);
        self::getEntityManager()->flush();

        $this->review($report, ReportStatus::Rejected);

        self::assertNull($this->reload(Store::class, $store->getId())->getInactivatedAt());
        $this->assertReviewedByAdmin($report, ReportStatus::Rejected);
    }

    public function testAcceptingAgainKeepsTheFirstDeactivationDate(): void
    {
        $deactivatedAt = new \DateTimeImmutable('2026-01-15 10:00:00');
        $store = $this->createStore('Already closed')->setInactivatedAt($deactivatedAt);
        $report = $this->createReport()->setStore($store);
        self::getEntityManager()->flush();

        $this->review($report, ReportStatus::Accepted);

        self::assertEquals($deactivatedAt, $this->reload(Store::class, $store->getId())->getInactivatedAt());
    }

    private function review(Report $report, ReportStatus $status): void
    {
        $crawler = $this->client->request('GET', '/admin/report/'.$report->getId().'/edit');
        self::assertResponseIsSuccessful();
        // EasyAdmin renders the enum choices by their position in ReportStatus::cases().
        $choice = array_search($status, ReportStatus::cases(), true);
        $this->client->submit($crawler->filter('button[data-action-name="saveAndReturn"]')->form([
            'Report[status]' => (string) $choice,
        ]));
        self::assertResponseRedirects();
    }

    private function assertReviewedByAdmin(Report $report, ReportStatus $status): void
    {
        $report = $this->reload(Report::class, $report->getId());
        self::assertSame($status, $report->getStatus());
        self::assertNotNull($report->getReviewAt());
        self::assertSame($this->admin->getId(), $report->getReviewBy()?->getId());
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function reload(string $class, ?int $id): object
    {
        $entityManager = self::getEntityManager();
        $entityManager->clear();
        $entity = $entityManager->find($class, $id);
        self::assertNotNull($entity);

        return $entity;
    }

    /** @param list<string> $roles */
    private function createUser(string $email, string $username, array $roles): User
    {
        $now = new \DateTimeImmutable();
        $user = new User()
            ->setEmail($email)
            ->setUsername($username)
            ->setName(ucfirst($username))
            ->setRoles($roles)
            ->setPassword('unused-in-this-test')
            ->setCreatedAt($now)
            ->setCguValidatedAt($now);
        self::getEntityManager()->persist($user);

        return $user;
    }

    private function createStore(string $name): Store
    {
        $store = new Store()
            ->setName($name)
            ->setAddress('1 Rue de Paris')
            ->setCity('Paris')
            ->setCountry('France')
            ->setPostalCode('75001')
            ->setCreatedBy($this->admin)
            ->setCreatedAt(new \DateTimeImmutable());
        self::getEntityManager()->persist($store);

        return $store;
    }

    private function createDrink(string $name): BubbleTea
    {
        $drink = new BubbleTea()
            ->setName($name)
            ->setCreatedBy($this->admin)
            ->setCreatedAt(new \DateTimeImmutable());
        self::getEntityManager()->persist($drink);

        return $drink;
    }

    private function createReport(): Report
    {
        $report = new Report()
            ->setAuthor($this->reporter)
            ->setReason(ReportReason::ClosedOrMoved)
            ->setCreatedAt(new \DateTimeImmutable());
        self::getEntityManager()->persist($report);

        return $report;
    }
}
