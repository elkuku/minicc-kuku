<?php

namespace App\Service;

use App\Entity\Deposit;
use App\Enum\PaymentMethodId;
use App\Helper\CsvParser\CsvObject;
use App\Helper\CsvParser\CsvParser;
use App\Repository\DepositRepository;
use App\Repository\PaymentMethodRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use UnexpectedValueException;

/**
 * @see \App\Tests\Service\DepositImporterTest
 */
readonly class DepositImporter
{
    public function __construct(
        private PaymentMethodRepository $paymentMethodRepository,
        private DepositRepository $depositRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function importFromRequest(Request $request): int
    {
        $entity = $this->paymentMethodRepository->find(PaymentMethodId::BANK->value);
        if (null === $entity) {
            throw new UnexpectedValueException('Invalid entity');
        }

        $csvData = $this->getCsvDataFromRequest($request);
        $insertCount = 0;

        foreach ($csvData->lines as $line) {
            if (!isset(
                $line->descripcion, $line->fecha,
                $line->{'numero de documento'}, $line->credito
            )) {
                continue;
            }

            if (!str_starts_with(
                $this->text($line->descripcion),
                'TRANSFERENCIA DIRECTA DE'
            )) {
                continue;
            }

            $deposit = new Deposit();
            $deposit->setEntity($entity)
                ->setDate(new DateTimeImmutable(str_replace('/', '-', $this->text($line->fecha))))
                ->setDocument($this->text($line->{'numero de documento'}))
                ->setAmount($this->text($line->credito));

            if (false === $this->depositRepository->has($deposit)) {
                $this->entityManager->persist($deposit);
                ++$insertCount;
            }
        }

        $this->entityManager->flush();

        return $insertCount;
    }

    private function text(mixed $value): string
    {
        return \is_scalar($value) ? (string) $value : '';
    }

    private function getCsvDataFromRequest(Request $request): CsvObject
    {
        $csvFile = $request->files->get('csv_file');
        if (!$csvFile instanceof UploadedFile) {
            throw new RuntimeException('No CSV file received.');
        }

        $path = $csvFile->getRealPath();
        if (!$path) {
            throw new RuntimeException('Invalid CSV file.');
        }

        $contents = file($path);
        if (false === $contents || [] === $contents) {
            throw new RuntimeException('Cannot read CSV file.');
        }

        return new CsvParser()->parseCSV($contents);
    }
}
