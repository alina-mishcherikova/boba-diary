<?php

namespace App\Tests\Controller;

use App\Entity\BubbleTea;
use App\Entity\Currency;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Form;

final class StoreMenuSuggestionControllerTest extends DatabaseWebTestCase
{
    private string $databasePath;
    private ?string $previousEnv;
    private ?string $previousServer;
    private KernelBrowser $client;
    private int $storeId;
    private int $drinkId;

    protected function setUp(): void
    {
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $this->databasePath = tempnam(sys_get_temp_dir(), 'store-menu-suggestion-');
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;
        $this->client = self::createClient();
        $entityManager = self::getEntityManager();
        new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $now = new \DateTimeImmutable();
        $user = new User()
            ->setEmail('menu-suggestion@example.com')
            ->setUsername('menu-suggestion')
            ->setName('Menu contributor')
            ->setPassword('unused-in-this-test')
            ->setCreatedAt($now)
            ->setCguValidatedAt($now);
        $currency = new Currency()->setCode('EUR')->setName('Euro')->setSymbol('€')->setIsActive(true);
        $store = new Store()
            ->setName('Tea shop')
            ->setAddress('10 Rue de Paris')
            ->setCity('Paris')
            ->setCountry('France')
            ->setPostalCode('75001')
            ->setCreatedBy($user)
            ->setCreatedAt($now)
            ->setCurrency($currency);
        $drink = new BubbleTea()->setName('Taro milk tea')->setCreatedBy($user)->setCreatedAt($now);

        foreach ([$user, $currency, $store, $drink] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $this->storeId = $store->getId();
        $this->drinkId = $drink->getId();
        $this->client->loginUser($user);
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

    public function testDuplicateDrinkShowsTheErrorAndKeepsTheReportForm(): void
    {
        $this->client->submit($this->menuForm());
        self::assertResponseRedirects('/explore/stores/'.$this->storeId);

        $this->client->submit($this->menuForm());
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-menu-drink-dialog][open]', 'This drink is already on this menu.');
        self::assertSelectorExists('#report-dialog form');
        self::assertSame(1, $this->menuItemCount());
    }

    public function testStoreThatLostItsCurrencyRejectsAnOpenMenuForm(): void
    {
        $form = $this->menuForm();
        $entityManager = self::getEntityManager();
        $store = $entityManager->find(Store::class, $this->storeId);
        self::assertNotNull($store);
        $store->setCurrency(null);
        $entityManager->flush();

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'This store has no currency set');
        self::assertSelectorExists('[data-open-menu-drink][disabled]');
        self::assertSelectorExists('#report-dialog form');
        self::assertSame(0, $this->menuItemCount());
    }

    public function testStoreDrinkLinkPreselectsTheCorrectMenuItemForATasting(): void
    {
        $this->client->submit($this->menuForm());
        self::assertResponseRedirects('/explore/stores/'.$this->storeId);
        $manager = self::getEntityManager();
        $store = $manager->find(Store::class, $this->storeId);
        $drink = $manager->find(BubbleTea::class, $this->drinkId);
        self::assertNotNull($store);
        self::assertNotNull($drink);
        $selectedItem = $manager->getRepository(StoreBubbleTea::class)->findOneBy(['store_id' => $store]);
        self::assertNotNull($selectedItem);
        $selectedId = $selectedItem->getId();
        $otherStore = new Store()->setName('Another shop')->setAddress('20 Rue de Paris')
            ->setCity('Paris')->setCountry('France')->setPostalCode('75001')
            ->setCreatedBy($store->getCreatedBy())->setCreatedAt(new \DateTimeImmutable())
            ->setCurrency($store->getCurrency());
        $otherItem = new StoreBubbleTea()->setStoreId($otherStore)->setBubbleTea($drink)
            ->setPrice('7.00')->setIsAvailable(true)->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($otherStore);
        $manager->persist($otherItem);
        $manager->flush();

        $this->client->request('GET', '/explore/stores/'.$this->storeId);
        $this->client->clickLink('Taro milk tea');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="/explore/stores/'.$this->storeId.'"]');
        $page = $this->client->clickLink('Log this drink');
        self::assertResponseIsSuccessful();
        $form = $page->selectButton('Save to my diary')->form();
        self::assertSame((string) $this->storeId, $form->getValues()['drink_log[store]']);
        self::assertSame((string) $selectedId, $form->getValues()['drink_log[menuItem]']);

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        $form = $this->client->getCrawler()->selectButton('Save to my diary')->form(['drink_log[rating]' => '4.5']);
        self::assertSame((string) $selectedId, $form->getValues()['drink_log[menuItem]']);
        $this->client->submit($form);
        self::assertResponseRedirects('/diary');
        $log = self::getEntityManager()->getRepository(\App\Entity\DrinkLog::class)->findOneBy([]);
        self::assertNotNull($log);
        self::assertSame($selectedId, $log->getMenuItem()?->getId());

        $this->client->request('GET', '/diary/log?drink='.$this->drinkId.'&menuItem=999999');
        self::assertResponseStatusCodeSame(404);
    }

    private function menuForm(): Form
    {
        $page = $this->client->request('GET', '/explore/stores/'.$this->storeId);
        self::assertResponseIsSuccessful();

        return $page->selectButton('Add to menu')->form([
            'store_menu_item[bubbleTea]' => (string) $this->drinkId,
            'store_menu_item[price]' => '5.00',
        ]);
    }

    private function menuItemCount(): int
    {
        return self::getEntityManager()->getRepository(StoreBubbleTea::class)->count([]);
    }
}
