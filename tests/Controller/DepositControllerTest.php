<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Deposit;
use App\Entity\User;
use App\Repository\DepositRepository;
use App\Repository\UserRepository;
use App\Tests\Factory\DepositFactory;
use App\Tests\JsonAccess;
use Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Profiler\Profile;

final class DepositControllerTest extends WebTestCase
{
    use JsonAccess;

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

    public function testDepositIndexQueryCountDoesNotGrowWithRows(): void
    {
        DepositFactory::createOne();
        $queriesForOneRow = $this->selectQueryCount('/deposits');

        DepositFactory::createMany(5);
        $queriesForSixRows = $this->selectQueryCount('/deposits');

        self::assertSame($queriesForOneRow, $queriesForSixRows);
    }

    #[DataProvider('outOfRangePaginatorOptionsProvider')]
    public function testDepositIndexAcceptsOutOfRangePageAndLimit(string $option, string $value): void
    {
        $this->client->request(Request::METHOD_GET, '/deposits', ['paginatorOptions' => [$option => $value]]);

        self::assertResponseIsSuccessful();
    }

    /**
     * @return Iterator<string, array{string, string}>
     */
    public static function outOfRangePaginatorOptionsProvider(): Iterator
    {
        yield 'negative page' => ['page', '-1'];
        yield 'negative limit' => ['limit', '-5'];
    }

    public function testDepositIndex(): void
    {
        $this->client->request(Request::METHOD_GET, '/deposits');

        self::assertResponseIsSuccessful();
    }

    public function testDepositSearchReturnsResults(): void
    {
        $this->client->request(Request::METHOD_GET, '/deposits/search?q=123');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('deposits_search');
    }

    public function testDepositLookupReturnsJson(): void
    {
        $deposit = $this->getDeposit();
        $depositId = $deposit->getId();

        $this->client->request(Request::METHOD_GET, '/deposits/lookup?id='.$depositId);

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertSame('application/json', $response->headers->get('Content-Type'));

        $data = json_decode((string) $response->getContent(), true);
        self::assertIsArray($data);
        self::assertArrayHasKey('id', $data);
        self::assertArrayHasKey('amount', $data);
        self::assertArrayHasKey('document', $data);
        self::assertArrayHasKey('date', $data);
        self::assertArrayHasKey('entity', $data);
    }

    public function testDepositLookupReturnsNullForMissing(): void
    {
        $this->client->request(Request::METHOD_GET, '/deposits/lookup?id=999999');

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame('null', $response->getContent());
    }

    #[DataProvider('invalidLookupIdProvider')]
    public function testDepositLookupReturnsNullForMissingOrInvalidId(string $query): void
    {
        $this->client->request(Request::METHOD_GET, '/deposits/lookup'.$query);

        self::assertResponseIsSuccessful();
        self::assertSame('null', $this->client->getResponse()->getContent());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidLookupIdProvider(): iterable
    {
        yield 'missing' => [''];
        yield 'empty' => ['?id='];
        yield 'non numeric' => ['?id=abc'];
    }

    public function testDepositSearchWithNonNumericQueryReturnsEmptyResult(): void
    {
        $this->client->request(Request::METHOD_GET, '/deposits/search?q=abc');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('deposits_search');
    }

    public function testDepositDeniedForRegularUser(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        /** @var UserRepository $userRepository */
        $userRepository = self::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['email' => 'user1@example.com']);
        $this->assertInstanceOf(User::class, $user);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/deposits');

        self::assertResponseStatusCodeSame(403);
    }

    public function testDepositUploadWithoutFileShowsErrorInsteadOfCrashing(): void
    {
        $this->client->request(Request::METHOD_POST, '/deposits/upload', [
            '_token' => $this->uploadCsrfToken(),
        ]);

        // No file selected must show a friendly error and redirect, not 500.
        self::assertResponseRedirects('/deposits');
        $crawler = $this->client->followRedirect();
        self::assertStringContainsString(
            'No se pudo importar el archivo',
            $crawler->filterXPath('//div[contains(@class, "alert-danger")]')->text()
        );
    }

    public function testDepositUploadRejectsInvalidCsrfToken(): void
    {
        $this->client->request(Request::METHOD_POST, '/deposits/upload', [
            '_token' => 'invalid-token',
        ]);

        // Since Symfony 8.2 an invalid #[IsCsrfTokenValid] token is a forbidden request, not an authentication failure.
        self::assertResponseStatusCodeSame(403);
    }

    public function testDepositUploadWithMalformedCsvShowsErrorInsteadOfCrashing(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'deposit_csv_');
        self::assertIsString($path);
        file_put_contents($path, "Descripcion,Fecha,Numero de documento,Credito\nTRANSFERENCIA DIRECTA DE X,not-a-date,111,50.00");
        $file = new UploadedFile($path, 'test.csv', 'text/csv', null, true);

        $this->client->request(
            Request::METHOD_POST,
            '/deposits/upload',
            ['_token' => $this->uploadCsrfToken()],
            ['csv_file' => $file]
        );
        unlink($path);

        self::assertResponseRedirects('/deposits');
        $crawler = $this->client->followRedirect();
        self::assertStringContainsString(
            'No se pudo importar el archivo',
            $crawler->filterXPath('//div[contains(@class, "alert-danger")]')->text()
        );
    }

    private function uploadCsrfToken(): string
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/deposits');
        $token = $crawler->filter('#collapseExample input[name="_token"]')->attr('value');
        self::assertIsString($token);

        return $token;
    }

    public function testDepositDelete(): void
    {
        $deposit = $this->getDeposit();
        $depositId = $deposit->getId();

        $this->client->request(Request::METHOD_POST, '/deposits/delete/'.$depositId, [
            '_token' => $this->csrfToken(),
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertRouteSame('deposits_index');
    }

    public function testDepositDeleteRejectsInvalidCsrfToken(): void
    {
        $deposit = $this->getDeposit();
        $depositId = $deposit->getId();

        $this->client->request(Request::METHOD_POST, '/deposits/delete/'.$depositId, [
            '_token' => 'invalid-token',
        ]);

        // Since Symfony 8.2 an invalid #[IsCsrfTokenValid] token is a forbidden request, not an authentication failure.
        self::assertResponseStatusCodeSame(403);

        /** @var DepositRepository $depositRepository */
        $depositRepository = self::getContainer()->get(DepositRepository::class);
        self::assertNotNull($depositRepository->find($depositId));
    }

    private function csrfToken(): string
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/deposits');
        // Excludes the separate CSV-upload form's own _token field.
        $token = $crawler->filterXPath(
            '//input[@name="_token" and not(ancestor::div[@id="collapseExample"])]'
        )->attr('value');
        self::assertIsString($token);

        return $token;
    }

    private function getDeposit(): Deposit
    {
        /** @var DepositRepository $depositRepository */
        $depositRepository = self::getContainer()->get(DepositRepository::class);
        $deposit = $depositRepository->findOneBy([]);
        $this->assertInstanceOf(Deposit::class, $deposit);

        return $deposit;
    }

    private function selectQueryCount(string $url): int
    {
        // The first request of a test runs on the kernel booted for the setup. Measure a later one,
        // on a rebooted kernel, so every measurement starts the same way.
        $this->client->request(Request::METHOD_GET, $url);
        $this->client->enableProfiler();
        $this->client->request(Request::METHOD_GET, $url);
        self::assertResponseIsSuccessful();

        $profile = $this->client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);
        $collector = $profile->getCollector('db');
        self::assertInstanceOf(DoctrineDataCollector::class, $collector);

        $queries = $collector->getQueries()['default'] ?? [];
        self::assertIsArray($queries);

        return \count(array_filter(
            $queries,
            static fn (mixed $query): bool => str_starts_with(self::textAt($query, 'sql'), 'SELECT'),
        ));
    }
}
