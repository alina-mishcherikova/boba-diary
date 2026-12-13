<?php

namespace App\Tests\Controller;

use App\Entity\BubbleTea;
use App\Entity\DrinkLog;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Entity\User;
use App\Enum\IceLevel;
use App\Enum\SugarLevel;
use App\Enum\Temperature;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class ProfileControllerTest extends DatabaseWebTestCase
{
    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'profile-test-');
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;

        $this->client = self::createClient();
        $this->entityManager = self::getEntityManager();
        new SchemaTool($this->entityManager)->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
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

    public function testProfileRequiresSignInAndShowsEmptyStates(): void
    {
        $user = $this->createUser('mira');
        $this->entityManager->flush();

        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/diary');
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/diary/log');
        self::assertResponseRedirects('/login');

        $this->client->loginUser($user);
        $this->client->request('GET', '/diary/log');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.drink-log a[href="/bubble/tea"]');
        self::assertSelectorNotExists('.drink-log a[href="/store"]');

        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Mira');
        self::assertSelectorTextContains('.profile-identity', '@mira');
        self::assertSelectorTextContains('.profile-recent .profile-empty', 'logged any drinks yet');
        self::assertSelectorNotExists('.profile-added');
        self::assertSelectorExists('.profile-topbar-actions input[data-search-input]');
        self::assertSelectorExists('.profile-topbar-actions a[href="/diary/log"]');
        self::assertSelectorNotExists('.profile-nav a[href="/my-locations"]');
        self::assertSelectorExists('.profile-diary-link[href="/diary"]');

        $this->client->request('GET', '/diary');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.tasting-empty', 'logged any drinks yet');
    }

    public function testProfileAndDiaryDisplayOnlyTheSignedInUsersActivity(): void
    {
        $now = new \DateTimeImmutable();
        $user = $this->createUser('mira')->setRoles(['ROLE_OWNER']);
        $other = $this->createUser('other');
        $tea = new BubbleTea()
            ->setName('Matcha Pearl Latte')
            ->setImageUrl('/images/home/matcha-pearl-latte.png')
            ->setCreatedAt($now)
            ->setCreatedBy($user);
        $otherTea = new BubbleTea()
            ->setName('Another user’s drink')
            ->setCreatedAt($now)
            ->setCreatedBy($other);
        $store = new Store()
            ->setName('Tea Lab')
            ->setAddress('42 Main Street')
            ->setCity('Brooklyn')
            ->setCountry('US')
            ->setPostalCode('11201')
            ->setCreatedAt($now)
            ->setCreatedBy($user);
        $menuItem = new StoreBubbleTea()
            ->setStoreId($store)
            ->setBubbleTea($tea)
            ->setPrice('5.00')
            ->setIsAvailable(true)
            ->setCreatedAt($now);

        foreach ([$tea, $otherTea, $store, $menuItem] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        $this->addLog($user, $menuItem, new \DateTimeImmutable('2026-09-16 12:00'), '4.5', 'First tasting')
            ->setSugarLevel(SugarLevel::Half)
            ->setIceLevel(IceLevel::Less)
            ->setTemperature(Temperature::Cold)
            ->setPhotoUrl('/images/home/matcha-pearl-latte.png');
        $this->addLog($user, $menuItem, new \DateTimeImmutable('2026-09-11 12:00'), '4.0', 'Second tasting');
        $this->addLog($user, $menuItem, new \DateTimeImmutable('2026-08-28 12:00'), '5.0', 'Earlier tasting');
        $this->addLog($user, $menuItem, new \DateTimeImmutable('2026-08-19 12:00'), '5.0', 'Fourth tasting');
        $this->addLog($user, $menuItem, new \DateTimeImmutable('2026-08-05 12:00'), '5.0', 'Oldest tasting');
        $this->addLog($other, $menuItem, new \DateTimeImmutable('2026-10-11 12:00'), '1.0', 'Another user’s note');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/profile');

        self::assertResponseIsSuccessful();
        self::assertSame(['5', '1'], $crawler->filter('.profile-stats dd')->each(static fn ($value) => $value->text()));
        self::assertSelectorCount(4, '.profile-entry');
        self::assertSelectorTextContains('.profile-entry:first-child', 'Matcha Pearl Latte');
        self::assertSelectorTextContains('.profile-entry:first-child', 'Tea Lab · Brooklyn');
        self::assertSelectorTextContains('.profile-entry:first-child', 'First tasting');
        self::assertSelectorTextContains('.profile-entry:first-child', '50% sugar');
        self::assertSelectorTextContains('.profile-entry:first-child', 'Less ice');
        self::assertSelectorExists('.profile-entry:first-child img[src$="/rating-half.svg"]');
        self::assertSelectorTextContains('.profile-entry:last-child', 'Fourth tasting');
        self::assertSelectorTextNotContains('main', 'Oldest tasting');
        self::assertSelectorTextNotContains('main', 'Another user’s');
        self::assertSelectorCount(1, '.profile-added-row');
        self::assertSelectorTextContains('.profile-added-row', 'Matcha Pearl Latte');
        self::assertSelectorExists('.profile-nav a[href="/my-locations"]');

        $crawler = $this->client->request('GET', '/diary?user='.$other->getId());
        self::assertResponseIsSuccessful();
        self::assertSame(['September 2026', 'August 2026'], $crawler->filter('.tasting-month h2')->each(static fn ($heading) => $heading->text()));
        self::assertSelectorTextContains('.tasting-month:first-child .tasting-month-heading', '2 entries · avg 4.3');
        self::assertSelectorTextContains('.tasting-month:last-child .tasting-month-heading', '3 entries · avg 5.0');
        self::assertSelectorCount(5, '.tasting-entry');
        self::assertSelectorTextContains('.tasting-entry:first-child', 'Tea Lab · Brooklyn');
        self::assertSelectorTextContains('.tasting-entry:first-child', '50% sugar · cold · less ice');
        self::assertSelectorTextContains('.tasting-entry:first-child time', '16 Sep 2026');
        self::assertSelectorExists('.tasting-entry:first-child .tasting-thumbnail > img[src="/uploads/diary/matcha-pearl-latte.png"]');
        self::assertSelectorCount(4, '.tasting-thumbnail.app-photo-empty > svg[fill="none"]');
        self::assertSelectorNotExists('#month-2026-10');
        self::assertSelectorTextNotContains('main', 'Show older entries');

        $crawler = $this->client->request('GET', '/explore/drinks');
        $this->client->click($crawler->selectLink('Matcha Pearl Latte')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.drink-summary h1', 'Matcha Pearl Latte');
        self::assertSelectorTextContains('.drink-score', '4.1 From 6 tastings');
        self::assertSelectorTextContains('.drink-personal', '5×');
        self::assertSelectorTextContains('.drink-store', 'Tea Lab');
        self::assertSelectorExists('.drink-spread meter[value="4"]');
        self::assertSelectorTextContains('.profile-nav [aria-current="page"]', 'Explore');

        $this->client->clickLink('Open my entries');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(5, '.tasting-entry');
        self::assertSelectorExists('a[href="/diary"]');
        self::assertSelectorTextNotContains('main', 'Another user’s note');

        $this->client->request('GET', '/diary?drink='.$otherTea->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.tasting-empty', 'logged this drink yet');

        $this->client->request('GET', '/explore/drinks/'.$otherTea->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.drink-score', 'No ratings yet');
        self::assertSelectorTextNotContains('.drink-stats', 'In your diary');
        self::assertSelectorTextContains('.drink-stores', 'No stores currently offer this drink.');

        $this->client->request('GET', '/explore/drinks/'.$tea->getId());
        $crawler = $this->client->clickLink('Log this drink');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'What did you drink?');
        self::assertSelectorCount(5, '.drink-log form h2');
        self::assertSelectorExists('.drink-log a[href="/store"]');
        self::assertSelectorExists('.drink-log a[href="/bubble/tea"]');
        $crawler = $this->client->submit($crawler->selectButton('Save to my diary')->form());
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.drink-log-notes .form-input li');

        $form = $crawler->selectButton('Save to my diary')->form([
            'drink_log[rating]' => '4.5',
            'drink_log[sugarLevel]' => '3',
            'drink_log[temperature]' => '1',
            'drink_log[iceLevel]' => '4',
            'drink_log[headline]' => 'Lovely texture',
            'drink_log[description]' => 'Chewy pearls.',
        ]);
        self::assertSame((string) $store->getId(), $form->getValues()['drink_log[store]']);
        self::assertSame((string) $menuItem->getId(), $form->getValues()['drink_log[menuItem]']);
        $this->client->submit($form);
        self::assertResponseRedirects('/diary');
        $this->client->followRedirect();
        self::assertSelectorCount(6, '.tasting-entry');
        self::assertSelectorTextContains('.tasting-entry:first-child', '50% sugar · cold · extra ice');
        self::assertSelectorTextSame('.tasting-entry:first-child .tasting-headline', 'Lovely texture');
        self::assertSelectorTextSame('.tasting-entry:first-child .tasting-note', 'Chewy pearls.');

        $log = $this->entityManager->getRepository(DrinkLog::class)->findOneBy(['headline' => 'Lovely texture']);
        self::assertNotNull($log);
        self::assertSame('Chewy pearls.', $log->getDescription());
    }

    public function testSignedInPagesShareNavigation(): void
    {
        $owner = $this->createUser('owner')->setRoles(['ROLE_OWNER']);
        $this->entityManager->flush();
        $this->client->loginUser($owner);

        foreach ([
            '/' => ['Home', 'page'],
            '/profile' => ['Profile', 'page'],
            '/diary' => ['My Diary', 'page'],
            '/my-locations' => ['My locations', 'page'],
            '/store' => ['My locations', 'location'],
            '/bubble/tea' => [null, null],
        ] as $url => [$currentLabel, $currentType]) {
            $crawler = $this->client->request('GET', $url);

            self::assertResponseIsSuccessful();
            self::assertSelectorCount(1, 'header.profile-topbar');
            self::assertSelectorNotExists('header a[href="/login"]');
            self::assertSame(['Home', 'Explore', 'My Diary', 'Profile', 'My locations'], $crawler->filter('.profile-nav > *')->each(static fn ($item) => $item->text()));
            self::assertSelectorExists('.profile-topbar-actions [data-search-url="/explore/suggestions"] input[aria-label="Search stores and bubble tea"]');
            self::assertSelectorTextContains('.profile-topbar-actions a[href="/diary/log"]', 'Log a drink');
            self::assertSelectorCount(1, '.profile-nav a[href="/explore"]');
            self::assertSelectorExists('.profile-nav a[href="/diary"]');

            if (null === $currentLabel) {
                self::assertSelectorNotExists('.profile-nav [aria-current]');
            } else {
                self::assertSelectorCount(1, '.profile-nav [aria-current]');
                self::assertSelectorTextContains('.profile-nav [aria-current="'.$currentType.'"]', $currentLabel);
            }
        }
    }

    public function testAddedDrinksArePaginatedAndBelongToTheSignedInUser(): void
    {
        $user = $this->createUser('mira');
        $other = $this->createUser('other');
        $now = new \DateTimeImmutable();
        for ($number = 1; $number <= 11; ++$number) {
            $drink = new BubbleTea()->setName('Tea '.$number)->setCreatedBy($user)->setCreatedAt($now);
            $this->entityManager->persist($drink);
        }
        $this->entityManager->persist(
            new BubbleTea()->setName('Private contribution')->setCreatedBy($other)->setCreatedAt($now),
        );
        $this->entityManager->flush();
        $this->client->loginUser($user);

        $page = $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
        self::assertSame(['Tea 11', 'Tea 10', 'Tea 9', 'Tea 8', 'Tea 7'], $page->filter('.profile-added-row h3')->each(static fn ($node) => $node->text()));
        self::assertSelectorTextContains('.profile-added .profile-section-heading', '11 suggestions');
        self::assertSelectorNotExists('.profile-added-pagination [rel="prev"]');
        self::assertSelectorTextContains('.profile-added-pagination', 'Page 1 of 3');

        $page = $this->client->click($this->client->getCrawler()->filter('.profile-added-pagination [rel="next"]')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(['Tea 6', 'Tea 5', 'Tea 4', 'Tea 3', 'Tea 2'], $page->filter('.profile-added-row h3')->each(static fn ($node) => $node->text()));
        self::assertSelectorExists('.profile-added-pagination [rel="prev"]');

        $this->client->click($this->client->getCrawler()->filter('.profile-added-pagination [rel="next"]')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.profile-added-row');
        self::assertSelectorTextContains('.profile-added-row', 'Tea 1');
        self::assertSelectorNotExists('.profile-added-pagination [rel="next"]');
        $this->client->click($this->client->getCrawler()->filter('.profile-added-pagination [rel="prev"]')->link());
        self::assertSelectorCount(5, '.profile-added-row');
        self::assertSelectorTextContains('.profile-added-pagination', 'Page 2 of 3');

        $this->client->request('GET', '/profile?addedPage=999');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.profile-added-pagination', 'Page 3 of 3');
        self::assertSelectorTextNotContains('.profile-added', 'Private contribution');

        foreach (['0', '-1', 'invalid'] as $invalidPage) {
            $this->client->request('GET', '/profile?addedPage='.$invalidPage);
            self::assertResponseStatusCodeSame(404);
        }
    }

    private function createUser(string $username): User
    {
        $now = new \DateTimeImmutable();
        $user = new User()
            ->setEmail($username.'@example.com')
            ->setUsername($username)
            ->setName(ucfirst($username))
            ->setPassword('unused-in-this-test')
            ->setCreatedAt($now)
            ->setCguValidatedAt($now);
        $this->entityManager->persist($user);

        return $user;
    }

    private function addLog(User $user, StoreBubbleTea $menuItem, \DateTimeImmutable $date, string $rating, string $note): DrinkLog
    {
        $log = new DrinkLog()
            ->setUser($user)
            ->setMenuItem($menuItem)
            ->setConsumedAt($date)
            ->setCreatedAt($date)
            ->setRating($rating)
            ->setDescription($note);
        $this->entityManager->persist($log);

        return $log;
    }
}
