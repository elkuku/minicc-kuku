<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\PaymentMethod;
use App\Entity\Store;
use App\Entity\Transaction;
use App\Entity\User;
use App\Repository\PaymentMethodRepository;
use App\Repository\StoreRepository;
use App\Repository\TransactionRepository;
use App\Repository\UserRepository;
use App\Type\TransactionType;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

final class TransactionControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        /** @var UserRepository $userRepository */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $admin = $userRepository->findOneBy(['email' => 'admin@example.com']);
        $this->assertInstanceOf(User::class, $admin);
        $this->client->loginUser($admin);
    }

    public function testTransactionIndex(): void
    {
        $this->client->request(Request::METHOD_GET, '/transactions');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('transactions_index');
    }

    public function testTransactionEditGetForm(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        $this->client->request(Request::METHOD_GET, '/transactions/edit/'.$transactionId);

        self::assertResponseIsSuccessful();
        self::assertRouteSame('transactions_edit');
    }

    public function testTransactionDeniedForRegularUser(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        /** @var UserRepository $userRepository */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['email' => 'user1@example.com']);
        $this->assertInstanceOf(User::class, $user);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/transactions');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTransactionEditPostForm(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        $this->client->request(
            Request::METHOD_GET,
            '/transactions/edit/'.$transactionId.'?view=/transactions'
        );
        $this->client->submitForm('Guardar', [
            'transaction_type[amount]' => '99.99',
            'transaction_type[comment]' => 'Updated via test',
        ]);

        self::assertResponseRedirects('/transactions');
    }

    public function testTransactionEditPostFormDefaultRedirect(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        $this->client->request(Request::METHOD_GET, '/transactions/edit/'.$transactionId);
        $this->client->submitForm('Guardar', [
            'transaction_type[amount]' => '88.88',
            'transaction_type[comment]' => 'Default redirect test',
        ]);

        self::assertResponseRedirects();
    }

    public function testTransactionDeleteWithViewRedirect(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        $this->client->request(Request::METHOD_POST, '/transactions/delete/'.$transactionId, [
            'view' => '/transactions',
            '_token' => $this->csrfToken(),
        ]);

        self::assertResponseRedirects('/transactions');
    }

    public function testTransactionDelete(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        $this->client->request(Request::METHOD_POST, '/transactions/delete/'.$transactionId, [
            '_token' => $this->csrfToken(),
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertRouteSame('transactions_index');
    }

    public function testTransactionDeleteRejectsExternalRedirect(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        $this->client->request(Request::METHOD_POST, '/transactions/delete/'.$transactionId, [
            'view' => 'https://evil.example.com/phish',
            '_token' => $this->csrfToken(),
        ]);

        self::assertResponseRedirects('/transactions');
    }

    public function testTransactionDeleteRejectsInvalidCsrfToken(): void
    {
        $transaction = $this->ensureTransactionExists();
        $transactionId = $transaction->getId();

        // An invalid CSRF token throws InvalidCsrfTokenException, which extends
        // AuthenticationException, so Symfony's security layer redirects to the
        // login page rather than returning a 403 directly.
        $this->client->request(Request::METHOD_POST, '/transactions/delete/'.$transactionId, [
            '_token' => 'invalid-token',
        ]);

        // Since Symfony 8.2 an invalid #[IsCsrfTokenValid] token is a forbidden request, not an authentication failure.
        self::assertResponseStatusCodeSame(403);

        /** @var TransactionRepository $transactionRepository */
        $transactionRepository = self::getContainer()->get(TransactionRepository::class);
        self::assertNotNull($transactionRepository->find($transactionId));
    }

    private function csrfToken(): string
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/transactions');
        $token = $crawler->filter('input[name="_token"]')->attr('value');
        self::assertIsString($token);

        return $token;
    }

    private function ensureTransactionExists(): Transaction
    {
        /** @var TransactionRepository $transactionRepository */
        $transactionRepository = self::getContainer()->get(TransactionRepository::class);
        $transaction = $transactionRepository->findOneBy([]);

        if (null !== $transaction) {
            return $transaction;
        }

        /** @var StoreRepository $storeRepository */
        $storeRepository = self::getContainer()->get(StoreRepository::class);
        $store = $storeRepository->findOneBy([]);
        $this->assertInstanceOf(Store::class, $store);

        /** @var UserRepository $userRepository */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['email' => 'admin@example.com']);
        $this->assertInstanceOf(User::class, $user);

        /** @var PaymentMethodRepository $pmRepository */
        $pmRepository = self::getContainer()->get(PaymentMethodRepository::class);
        $paymentMethod = $pmRepository->findOneBy([]);
        $this->assertInstanceOf(PaymentMethod::class, $paymentMethod);

        $transaction = new Transaction();
        $transaction->setStore($store);
        $transaction->setUser($user);
        $transaction->setType(TransactionType::payment);
        $transaction->setMethod($paymentMethod);
        $transaction->setDate(new DateTimeImmutable());
        $transaction->setAmount('50.00');

        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->persist($transaction);
        $em->flush();

        return $transaction;
    }
}
