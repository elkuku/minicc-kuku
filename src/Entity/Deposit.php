<?php

namespace App\Entity;

use App\Enum\PaymentMethodId;
use App\Repository\DepositRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\OneToOne;
use UnexpectedValueException;

/**
 * @see \App\Tests\Entity\DepositTest
 */
#[Entity(repositoryClass: DepositRepository::class)]
class Deposit
{
    #[Column, Id, GeneratedValue]
    private ?int $id = null;

    #[ManyToOne]
    private ?PaymentMethod $entity = null;

    #[Column(type: Types::DATE_IMMUTABLE, nullable: false)]
    private DateTimeImmutable $date;

    #[Column(length: 150, nullable: false)]
    private string $document;

    #[Column(type: Types::DECIMAL, precision: 13, scale: 2, nullable: false)]
    private string $amount;

    #[OneToOne(targetEntity: Transaction::class, mappedBy: 'deposit', cascade: [
        'persist',
        'remove',
    ])]
    private ?Transaction $transaction = null;

    public function getEntity(): PaymentMethod
    {
        return $this->entity ?? throw new UnexpectedValueException('The deposit has no payment method!');
    }

    public function setEntity(PaymentMethod $entity): static
    {
        if (PaymentMethodId::BAR->value === $entity->getId()) {
            throw new UnexpectedValueException('The entity with ID "1" is supposed to be the BAR payment method!');
        }

        $this->entity = $entity;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(DateTimeImmutable $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getDocument(): string
    {
        return $this->document;
    }

    public function setDocument(string $document): static
    {
        $this->document = $document;

        return $this;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getTransaction(): ?Transaction
    {
        return $this->transaction;
    }

    public function setTransaction(?Transaction $transaction): self
    {
        // unset the owning side of the relation if necessary
        if (!$transaction instanceof Transaction && $this->transaction instanceof Transaction) {
            $this->transaction->setDeposit(null);
        }

        // set the owning side of the relation if necessary
        if ($transaction instanceof Transaction && $transaction->getDeposit() !== $this) {
            $transaction->setDeposit($this);
        }

        $this->transaction = $transaction;

        return $this;
    }
}
