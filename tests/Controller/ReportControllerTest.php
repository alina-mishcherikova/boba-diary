<?php

namespace App\Tests\Controller;

use App\Entity\BubbleTea;
use App\Entity\Report;
use App\Entity\Store;
use App\Entity\User;
use App\Enum\ReportReason;
use App\Enum\ReportStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ReportControllerTest extends WebTestCase
{
    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $user;

    protected function setUp(): void
    {
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $this->databasePath = tempnam(sys_get_temp_dir(), 'report-test-');
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        $now = new \DateTimeImmutable();
        $this->user = (new User())
            ->setEmail('reporter@example.com')
            ->setRoles(['ROLE_USER'])
            ->setPassword('unused-in-this-test')
            ->setUsername('reporter')
            ->setName('Reporter')
            ->setCreatedAt($now)
            ->setCguValidatedAt($now);
        $this->entityManager->persist($this->user);
        $this->entityManager->flush();
        $this->client->loginUser($this->user);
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

    public function testReportDrinkShowsConfirmationAndRejectsDuplicate(): void
    {
        $drink = (new BubbleTea())
            ->setName('Taro milk tea')
            ->setCreatedBy($this->user)
            ->setCreatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($drink);
        $this->entityManager->flush();
        $url = '/explore/drinks/'.$drink->getId();

        $this->sendReport($url, ReportReason::IncorrectInformation);
        self::assertResponseRedirects($url);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-popup-success', 'Your report has been sent for review.');
        self::assertSelectorExists('.flash-popup-success[data-redirect-url="/explore/drinks"]');

        $reports = $this->entityManager->getRepository(Report::class)->findBy(['bubbleTea' => $drink]);
        self::assertCount(1, $reports);
        self::assertSame(ReportReason::IncorrectInformation, $reports[0]->getReason());
        self::assertSame(ReportStatus::Pending, $reports[0]->getStatus());
        self::assertSame($this->user->getId(), $reports[0]->getAuthor()?->getId());

        $this->sendReport($url, ReportReason::Duplicate);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-popup-warning', 'You have already reported this drink.');
        self::assertSelectorNotExists('.flash-popup[data-redirect-url]');
        self::assertSame(1, $this->entityManager->getRepository(Report::class)->count(['bubbleTea' => $drink]));
    }

    public function testReportStoreShowsConfirmationAndRejectsDuplicate(): void
    {
        $store = (new Store())
            ->setName('Tea shop')
            ->setAddress('10 Rue de Paris')
            ->setCity('Paris')
            ->setCountry('France')
            ->setPostalCode('75001')
            ->setCreatedBy($this->user)
            ->setCreatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($store);
        $this->entityManager->flush();
        $url = '/explore/stores/'.$store->getId();

        $this->sendReport($url, ReportReason::ClosedOrMoved);
        self::assertResponseRedirects($url);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-popup-success', 'Your report has been sent for review.');
        self::assertSelectorExists('.flash-popup-success[data-redirect-url="/explore"]');
        self::assertSame(1, $this->entityManager->getRepository(Report::class)->count(['store' => $store]));

        $this->sendReport($url, ReportReason::Other);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-popup-warning', 'You have already reported this store.');
        self::assertSame(1, $this->entityManager->getRepository(Report::class)->count(['store' => $store]));
    }

    public function testReportWithoutReasonShowsWarning(): void
    {
        $drink = (new BubbleTea())
            ->setName('Jasmine tea')
            ->setCreatedBy($this->user)
            ->setCreatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($drink);
        $this->entityManager->flush();
        $url = '/explore/drinks/'.$drink->getId();

        $crawler = $this->client->request('GET', $url);
        $token = $crawler->filter('#report-dialog input[name="report[_token]"]')->attr('value');
        $this->client->request('POST', $url.'/report', ['report' => ['_token' => $token, 'reason' => '']]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash-popup-warning', 'Your report could not be sent.');
        self::assertSame(0, $this->entityManager->getRepository(Report::class)->count([]));
    }

    private function sendReport(string $pageUrl, ReportReason $reason): void
    {
        $crawler = $this->client->request('GET', $pageUrl);
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('#report-dialog')->selectButton('Send report')->form([
            'report[reason]' => (string) $reason->value,
        ]);
        $this->client->submit($form);
    }
}
