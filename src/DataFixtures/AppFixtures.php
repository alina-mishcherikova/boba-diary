<?php

namespace App\DataFixtures;

use App\Entity\BubbleTea;
use App\Entity\Currency;
use App\Entity\DrinkLog;
use App\Entity\Report;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Entity\User;
use App\Enum\IceLevel;
use App\Enum\ReportReason;
use App\Enum\SugarLevel;
use App\Enum\Temperature;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Demo data for local development and project review.
 * The accounts and password are public development defaults.
 */
final class AppFixtures extends Fixture
{
    public const string PASSWORD = 'BobaDemo123!';
    public const string ADMIN_EMAIL = 'admin@boba.test';
    public const string OWNER_EMAIL = 'owner@boba.test';
    public const string USER_EMAIL = 'user@boba.test';

    /** Demo pictures shipped in public/images, copied into the upload folder. */
    private const array CATALOG_IMAGES = [
        'images/home/taro-milk-tea.png' => 'demo-taro-milk-tea.png',
        'images/home/brown-sugar-boba.png' => 'demo-brown-sugar-boba.png',
        'images/home/matcha-pearl-latte.png' => 'demo-matcha-pearl-latte.png',
        'images/home/strawberry-oolong.png' => 'demo-strawberry-oolong.png',
        'images/profile/tea-shop.png' => 'demo-tea-shop.png',
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $this->copyCatalogImages();
        $now = new \DateTimeImmutable();

        $admin = $this->user($manager, self::ADMIN_EMAIL, 'admin', 'Ada Admin', ['ROLE_ADMIN'], $now);
        $owner = $this->user($manager, self::OWNER_EMAIL, 'owner', 'Oscar Owner', ['ROLE_OWNER'], $now);
        $user = $this->user($manager, self::USER_EMAIL, 'user', 'Uma User', [], $now);

        $eur = $this->currency($manager, 'EUR', 'Euro', '€');
        $this->currency($manager, 'USD', 'US dollar', '$');
        $this->currency($manager, 'GBP', 'Pound sterling', '£');

        $stores = [
            'pearl' => $this->store($manager, 'Pearl Corner', '12 Rue Sainte-Catherine', 'Bordeaux', '33000', $owner, $eur, $now),
            'tapioca' => $this->store($manager, 'Tapioca Lab', '4 Place du Capitole', 'Toulouse', '31000', $owner, $eur, $now),
            'moon' => $this->store($manager, 'Moon Tea House', '27 Rue de la République', 'Lyon', '69002', $admin, $eur, $now),
        ];

        $drinks = [
            'taro' => $this->drink($manager, 'Taro milk tea', 'Creamy taro with black tapioca pearls.', 'demo-taro-milk-tea.png', $owner, $now),
            'brown' => $this->drink($manager, 'Brown sugar boba', 'Fresh milk with caramelised brown sugar syrup.', 'demo-brown-sugar-boba.png', $owner, $now),
            'matcha' => $this->drink($manager, 'Matcha pearl latte', 'Ceremonial matcha, milk and honey pearls.', 'demo-matcha-pearl-latte.png', $user, $now),
            'oolong' => $this->drink($manager, 'Strawberry oolong', 'Roasted oolong tea with strawberry pulp.', 'demo-strawberry-oolong.png', $admin, $now),
        ];

        $menu = [
            'pearl-taro' => $this->menuItem($manager, $stores['pearl'], $drinks['taro'], '5.50', $now),
            'pearl-brown' => $this->menuItem($manager, $stores['pearl'], $drinks['brown'], '6.20', $now),
            'pearl-matcha' => $this->menuItem($manager, $stores['pearl'], $drinks['matcha'], '6.00', $now),
            'tapioca-brown' => $this->menuItem($manager, $stores['tapioca'], $drinks['brown'], '5.90', $now),
            'tapioca-oolong' => $this->menuItem($manager, $stores['tapioca'], $drinks['oolong'], '5.40', $now),
            'moon-taro' => $this->menuItem($manager, $stores['moon'], $drinks['taro'], '5.80', $now),
            'moon-oolong' => $this->menuItem($manager, $stores['moon'], $drinks['oolong'], '5.60', $now),
            'moon-matcha' => $this->menuItem($manager, $stores['moon'], $drinks['matcha'], '6.30', $now),
        ];

        // Spread over several months so the diary history shows month groups.
        $this->log($manager, $user, $menu['pearl-taro'], $eur, $now->modify('-3 days'), '4.5', 'Perfectly chewy', 'Not too sweet, the pearls were warm and soft.', SugarLevel::Half, IceLevel::Less, Temperature::Cold);
        $this->log($manager, $user, $menu['tapioca-brown'], $eur, $now->modify('-12 days'), '5.0', 'Best brown sugar so far', 'Rich caramel stripes and very fresh milk.', SugarLevel::Full, IceLevel::None, Temperature::Lukewarm);
        $this->log($manager, $user, $menu['moon-oolong'], $eur, $now->modify('-34 days'), '3.5', 'Refreshing', 'Nice roasted taste, the strawberry was a bit shy.', SugarLevel::Quarter, IceLevel::Normal, Temperature::Cold);
        $this->log($manager, $user, $menu['pearl-matcha'], $eur, $now->modify('-41 days'), '4.0', null, 'Smooth matcha, honey pearls go well with it.', SugarLevel::Half, IceLevel::Normal, Temperature::Cold);
        $this->log($manager, $user, $menu['moon-taro'], $eur, $now->modify('-70 days'), '2.5', 'Too sweet for me', null, SugarLevel::Full, IceLevel::Extra, Temperature::Cold);
        $this->log($manager, $owner, $menu['pearl-brown'], $eur, $now->modify('-5 days'), '4.5', 'House favourite', 'Our best seller for a reason.', SugarLevel::ThreeQuarters, IceLevel::Less, Temperature::Hot);

        // A pending report so the administrator has something to review.
        $manager->persist(new Report()
            ->setAuthor($user)
            ->setStore($stores['moon'])
            ->setReason(ReportReason::ClosedOrMoved)
            ->setCreatedAt($now->modify('-1 day')));

        $manager->flush();
    }

    /** @param list<string> $roles */
    private function user(ObjectManager $manager, string $email, string $username, string $name, array $roles, \DateTimeImmutable $now): User
    {
        $user = new User()
            ->setEmail($email)
            ->setUsername($username)
            ->setName($name)
            ->setRoles($roles)
            ->setIsVerified(true)
            ->setCreatedAt($now)
            ->setCguValidatedAt($now);
        $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));
        $manager->persist($user);

        return $user;
    }

    private function currency(ObjectManager $manager, string $code, string $name, string $symbol): Currency
    {
        $currency = new Currency()->setCode($code)->setName($name)->setSymbol($symbol)->setIsActive(true);
        $manager->persist($currency);

        return $currency;
    }

    private function store(ObjectManager $manager, string $name, string $address, string $city, string $postalCode, User $owner, Currency $currency, \DateTimeImmutable $now): Store
    {
        $store = new Store()
            ->setName($name)
            ->setAddress($address)
            ->setCity($city)
            ->setCountry('France')
            ->setPostalCode($postalCode)
            ->setImageName('demo-tea-shop.png')
            ->setCurrency($currency)
            ->setCreatedBy($owner)
            ->setCreatedAt($now);
        $manager->persist($store);

        return $store;
    }

    private function drink(ObjectManager $manager, string $name, string $description, string $image, User $author, \DateTimeImmutable $now): BubbleTea
    {
        $drink = new BubbleTea()
            ->setName($name)
            ->setDescription($description)
            ->setImageName($image)
            ->setCreatedBy($author)
            ->setCreatedAt($now);
        $manager->persist($drink);

        return $drink;
    }

    private function menuItem(ObjectManager $manager, Store $store, BubbleTea $drink, string $price, \DateTimeImmutable $now): StoreBubbleTea
    {
        $item = new StoreBubbleTea()
            ->setStoreId($store)
            ->setBubbleTea($drink)
            ->setPrice($price)
            ->setIsAvailable(true)
            ->setCreatedAt($now);
        $manager->persist($item);

        return $item;
    }

    private function log(
        ObjectManager $manager,
        User $user,
        StoreBubbleTea $item,
        Currency $currency,
        \DateTimeImmutable $date,
        string $rating,
        ?string $headline,
        ?string $description,
        SugarLevel $sugar,
        IceLevel $ice,
        Temperature $temperature,
    ): void {
        $manager->persist(new DrinkLog()
            ->setUser($user)
            ->setMenuItem($item)
            ->setPaidPrice($item->getPrice())
            ->setCurrency($currency)
            ->setConsumedAt($date)
            ->setCreatedAt($date)
            ->setRating($rating)
            ->setHeadline($headline)
            ->setDescription($description)
            ->setSugarLevel($sugar)
            ->setIceLevel($ice)
            ->setTemperature($temperature));
    }

    private function copyCatalogImages(): void
    {
        $filesystem = new Filesystem();
        foreach (self::CATALOG_IMAGES as $source => $target) {
            $filesystem->copy($this->publicDir.'/'.$source, $this->publicDir.'/uploads/catalog/'.$target);
        }
    }
}
