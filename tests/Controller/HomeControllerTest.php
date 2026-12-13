<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;

final class HomeControllerTest extends DatabaseWebTestCase
{
    public function testIndex(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Every bubble tea you’ve ever loved, in one place.');
        self::assertSelectorExists('header a[href="/login"]');
        self::assertSelectorExists('header.profile-topbar a[href="/register"]');
        self::assertSelectorExists('header nav a[href="#how-it-works"]');
        self::assertSelectorCount(3, '#how-it-works .home-step');
        self::assertSelectorExists('#signup a[href="/register"]');
    }

    public function testRegistrationFromHome(): void
    {
        $databasePath = tempnam(sys_get_temp_dir(), 'home-registration-');
        self::assertNotFalse($databasePath);
        $previousEnv = $_ENV['DATABASE_URL'] ?? null;
        $previousServer = $_SERVER['DATABASE_URL'] ?? null;
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$databasePath;

        try {
            $client = self::createClient();
            $entityManager = self::getEntityManager();
            new SchemaTool($entityManager)->createSchema([$entityManager->getClassMetadata(User::class)]);

            $client->request('GET', '/');
            $crawler = $client->clickLink('Create your free account');
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', 'Create your diary');
            $fields = [
                'registration_form[name]' => 'Mira Halloway',
                'registration_form[username]' => 'mirah',
                'registration_form[email]' => 'mira@example.com',
                'registration_form[plainPassword]' => 'bubble-tea-123',
            ];
            $crawler = $client->submit($crawler->selectButton('Create account')->form($fields));

            self::assertResponseStatusCodeSame(422);
            self::assertSelectorTextContains('form.registration-form', 'You should agree to our terms.');

            $client->submit($crawler->selectButton('Create account')->form($fields + ['registration_form[agreeTerms]' => true]));
            self::assertResponseRedirects('/profile');

            $client->request('GET', '/');
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('#signup a[href="/profile"]');
            self::assertSelectorNotExists('#signup a[href="/register"]');
        } finally {
            if (null === $previousEnv) {
                unset($_ENV['DATABASE_URL']);
            } else {
                $_ENV['DATABASE_URL'] = $previousEnv;
            }
            if (null === $previousServer) {
                unset($_SERVER['DATABASE_URL']);
            } else {
                $_SERVER['DATABASE_URL'] = $previousServer;
            }
            unlink($databasePath);
        }
    }
}
