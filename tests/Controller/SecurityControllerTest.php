<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityControllerTest extends WebTestCase
{
    public function testLoginForm(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1#login-title', 'Welcome back');
        self::assertSelectorExists('form.login-form input[name="email"][type="email"]');
        self::assertSelectorExists('form.login-form input[name="password"][type="password"]');
        self::assertSelectorExists('form.login-form input[name="_csrf_token"]');
        self::assertSelectorExists('form.login-form input[name="_remember_me"]');
        self::assertSelectorTextContains('form.login-form button[type="submit"]', 'Sign in');
    }
}
