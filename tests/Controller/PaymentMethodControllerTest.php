<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\PaymentMethod;
use App\Entity\User;
use App\Repository\PaymentMethodRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

final class PaymentMethodControllerTest extends WebTestCase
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

    public function testPaymentMethodIndex(): void
    {
        $this->client->request(Request::METHOD_GET, '/payment-methods');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('payment_methods_index');
    }

    public function testPaymentMethodIndexAjax(): void
    {
        $this->client->request(Request::METHOD_GET, '/payment-methods?ajax=1');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('payment_methods_index');
    }

    public function testPaymentMethodCreateGetForm(): void
    {
        $this->client->request(Request::METHOD_GET, '/payment-methods/create');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('payment_methods_create');
    }

    public function testPaymentMethodEditGetForm(): void
    {
        /** @var PaymentMethodRepository $paymentMethodRepository */
        $paymentMethodRepository = self::getContainer()->get(PaymentMethodRepository::class);
        $method = $paymentMethodRepository->findOneBy(['name' => 'Bar']);
        $this->assertInstanceOf(PaymentMethod::class, $method);
        $methodId = $method->getId();

        $this->client->request(Request::METHOD_GET, '/payment-methods/edit/'.$methodId);

        self::assertResponseIsSuccessful();
        self::assertRouteSame('payment_methods_edit');
    }

    public function testPaymentMethodCreatePostValidForm(): void
    {
        $this->client->request(Request::METHOD_GET, '/payment-methods/create');
        $this->client->submitForm('Guardar', [
            'payment_method[name]' => 'test-new-method',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertRouteSame('payment_methods_index');
    }

    public function testPaymentMethodEditPostValidForm(): void
    {
        /** @var PaymentMethodRepository $paymentMethodRepository */
        $paymentMethodRepository = self::getContainer()->get(PaymentMethodRepository::class);
        $method = $paymentMethodRepository->findOneBy(['name' => 'gye-1005345']);
        $this->assertInstanceOf(PaymentMethod::class, $method);
        $methodId = $method->getId();

        $this->client->request(Request::METHOD_GET, '/payment-methods/edit/'.$methodId);
        $this->client->submitForm('Guardar', [
            'payment_method[name]' => 'gye-1005345-updated',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertRouteSame('payment_methods_index');
    }

    public function testPaymentMethodEditWithBlankNameFailsValidationInsteadOfCrashing(): void
    {
        /** @var PaymentMethodRepository $paymentMethodRepository */
        $paymentMethodRepository = self::getContainer()->get(PaymentMethodRepository::class);
        $method = $paymentMethodRepository->findOneBy(['name' => 'gye-1005345']);
        $this->assertInstanceOf(PaymentMethod::class, $method);
        $methodId = $method->getId();

        $this->client->request(Request::METHOD_GET, '/payment-methods/edit/'.$methodId);
        $this->client->submitForm('Guardar', [
            'payment_method[name]' => '',
        ]);

        // Editing an *existing* record (non-null current name) with a blank
        // submission must fail NotBlank validation (422), not crash with a 500 -
        // PaymentMethod::setName() takes a non-nullable string. A brand new
        // entity wouldn't reproduce this: its name starts as null already, so
        // Symfony's "unchanged value" optimization skips calling the setter.
        self::assertResponseStatusCodeSame(422);
    }

    public function testPaymentMethodDeniedForRegularUser(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        /** @var UserRepository $userRepository */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['email' => 'user1@example.com']);
        $this->assertInstanceOf(User::class, $user);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/payment-methods');

        self::assertResponseStatusCodeSame(403);
    }

    // Delete test last since it modifies the database
    public function testPaymentMethodDelete(): void
    {
        $method = $this->ensurePaymentMethodForDelete();
        $methodId = $method->getId();

        $this->client->request(Request::METHOD_POST, '/payment-methods/delete/'.$methodId, [
            '_token' => $this->csrfToken(),
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertRouteSame('payment_methods_index');
    }

    public function testPaymentMethodDeleteRejectsInvalidCsrfToken(): void
    {
        $method = $this->ensurePaymentMethodForDelete();
        $methodId = $method->getId();

        $this->client->request(Request::METHOD_POST, '/payment-methods/delete/'.$methodId, [
            '_token' => 'invalid-token',
        ]);

        // Since Symfony 8.2 an invalid #[IsCsrfTokenValid] token is a forbidden request, not an authentication failure.
        self::assertResponseStatusCodeSame(403);

        /** @var PaymentMethodRepository $paymentMethodRepository */
        $paymentMethodRepository = self::getContainer()->get(PaymentMethodRepository::class);
        self::assertNotNull($paymentMethodRepository->find($methodId));
    }

    private function csrfToken(): string
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/payment-methods');
        $token = $crawler->filter('input[name="_token"]')->attr('value');
        self::assertIsString($token);

        return $token;
    }

    private function ensurePaymentMethodForDelete(): PaymentMethod
    {
        $method = new PaymentMethod();
        $method->setName('test-delete-me');

        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->persist($method);
        $em->flush();

        return $method;
    }
}
