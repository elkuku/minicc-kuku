<?php

declare(strict_types=1);

namespace App\Tests;

use App\Repository\UserRepository;
use PHPUnit\Framework\ExpectationFailedException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use UnexpectedValueException;

final class StoreAccessTest extends WebTestCase
{
    public function testAnonymousAccess(): void
    {
        $client = self::createClient();

        $client->request(Request::METHOD_GET, '/stores/1');
        self::assertResponseRedirects();
        $crawler = $client->followRedirect();

        try {
            self::assertSelectorTextContains('h2', 'Ingresar');
        } catch (ExpectationFailedException $expectationFailedException) {
            file_put_contents('gugu.html', $crawler->html());

            throw $expectationFailedException;
        }
    }

    public function testAccessWrongUser(): void
    {
        $client = self::createClient();
        /**
         * @var UserRepository $userRepository
         */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $testUser = $userRepository
            ->findOneBy([
                'email' => 'user2@example.com',
            ]);
        if (null === $testUser) {
            throw new UnexpectedValueException('User not found.');
        }

        $client->loginUser($testUser);

        $crawler = $client->request(Request::METHOD_GET, '/stores/1');
        try {
            //  self::assertSelectorTextContains('small', 'Forbidden');
            $this->assertStringContainsString("The user doesn't have ROLE_ADMIN", (string) $client->getResponse()->getContent());
        } catch (ExpectationFailedException $expectationFailedException) {
            file_put_contents('guguxx1a.html', $crawler->html());
            file_put_contents('guguxx1a.html', $client->getResponse()->getContent());

            throw $expectationFailedException;
        }
    }

    public function testAccess(): void
    {
        $client = self::createClient();
        /**
         * @var UserRepository $userRepository
         */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $testUser = $userRepository
            ->findOneBy([
                'email' => 'user1@example.com',
            ]);
        if (null === $testUser) {
            throw new UnexpectedValueException('User not found.');
        }

        $client->loginUser($testUser);

        $crawler = $client->request(Request::METHOD_GET, '/stores/1');
        try {
            self::assertSelectorTextContains('h2', 'Transacciones');
        } catch (ExpectationFailedException $expectationFailedException) {
            file_put_contents('guguyy.html', $crawler->html());

            throw $expectationFailedException;
        }
    }
}
