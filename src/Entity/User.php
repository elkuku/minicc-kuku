<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\UserRole;
use App\Repository\UserRepository;
use App\Type\Gender;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\OneToMany;
use Doctrine\ORM\Mapping\Table;
use Override;
use Stringable;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @see \App\Tests\Entity\UserTest
 */
#[UniqueEntity(fields: 'email', message: 'This email address is already in use')]
#[Entity(repositoryClass: UserRepository::class)]
// "user" is a reserved word in PostgreSQL.
#[Table(name: '`user`')]
class User implements UserInterface, Stringable
{
    final public const array ROLES
        = [
            'user' => 'ROLE_USER',
            'cashier' => 'ROLE_CASHIER',
            'admin' => 'ROLE_ADMIN',
        ];

    #[Column, Id, GeneratedValue]
    private ?int $id = 0;

    /**
     * @var Collection<int, Store> $stores
     */
    #[OneToMany(targetEntity: Store::class, mappedBy: 'user')]
    private Collection $stores;

    #[NotBlank]
    #[Email(message: "The email '{{ value }}' is not a valid email.")]
    #[Column(type: Types::STRING, length: 255, unique: true)]
    private string $email;

    #[NotBlank]
    #[Column(type: Types::STRING, length: 40)]
    private ?string $name = null;

    #[Column(type: Types::STRING, length: 50, enumType: UserRole::class)]
    private UserRole $role = UserRole::USER;

    #[Column(enumType: Gender::class)]
    private Gender $gender;

    #[NotBlank]
    #[Column(type: Types::STRING, length: 50, nullable: false)]
    private string $inqCi = '';

    #[Column(type: Types::STRING, length: 13, nullable: true)]
    private ?string $inqRuc = '';

    #[Column(type: Types::STRING, length: 25, nullable: true)]
    private ?string $telefono = '';

    #[Column(type: Types::STRING, length: 25, nullable: true)]
    private ?string $telefono2 = '';

    #[Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $direccion = '';

    #[Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $googleId = null;

    #[Column(nullable: true)]
    private ?bool $isActive = null;

    public function __construct()
    {
        $this->stores = new ArrayCollection();
    }

    /**
     * @return array{
     *     id: int|null,
     *     email: string|null
     * }
     */
    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
        ];
    }

    /**
     * @param array{
     *     id: int|null,
     *     email: string|null
     * } $data
     */
    public function __unserialize(array $data): void
    {
        $this->id = $data['id'] ?? null;
        $this->email = $data['email'] ?? '';
    }

    #[Override]
    public function __toString(): string
    {
        return (string) $this->name;
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        assert('' !== $this->email);

        return $this->email;
    }

    /**
     * @return string[]
     */
    #[Override]
    public function getRoles(): array
    {
        $roles = [$this->getRole()->value];

        // guarantee every user at least has ROLE_USER
        $roles[] = UserRole::USER->value;

        return \array_unique($roles);
    }

    public function getRole(): UserRole
    {
        return $this->role;
    }

    public function setRole(UserRole $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function setIdentifier(string $identifier): self
    {
        $this->email = $identifier;

        return $this;
    }

    /**
     * @param string[] $roles
     */
    public function setRoles(array $roles): self
    {
        $this->role = UserRole::from($roles[0]);

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getPassword(): ?string
    {
        return null;
    }

    public function getSalt(): ?string
    {
        return null;
    }

    public function getInqCi(): string
    {
        return $this->inqCi;
    }

    public function setInqCi(string $inqCi): static
    {
        $this->inqCi = $inqCi;

        return $this;
    }

    public function getInqRuc(): ?string
    {
        return $this->inqRuc;
    }

    public function setInqRuc(?string $inqRuc): static
    {
        $this->inqRuc = $inqRuc;

        return $this;
    }

    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    public function setTelefono(?string $telefono): static
    {
        $this->telefono = $telefono;

        return $this;
    }

    public function getTelefono2(): ?string
    {
        return $this->telefono2;
    }

    public function setTelefono2(?string $telefono2): static
    {
        $this->telefono2 = $telefono2;

        return $this;
    }

    public function getDireccion(): ?string
    {
        return $this->direccion;
    }

    public function setDireccion(?string $direccion): static
    {
        $this->direccion = $direccion;

        return $this;
    }

    public function addStore(Store $store): static
    {
        $this->stores->add($store);

        return $this;
    }

    public function removeStore(Store $store): static
    {
        $this->stores->removeElement($store);

        return $this;
    }

    /**
     * @return Collection<int, Store>
     */
    public function getStores(): Collection
    {
        return $this->stores;
    }

    public function getGender(): Gender
    {
        return $this->gender;
    }

    public function setGender(Gender $gender): static
    {
        $this->gender = $gender;

        return $this;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setGoogleId(string $googleId): self
    {
        $this->googleId = $googleId;

        return $this;
    }

    public function isIsActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }
}
