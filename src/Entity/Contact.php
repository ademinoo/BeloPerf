<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Renseigne ton nom.')]
    #[Assert\Length(max: 255)]
    #[Assert\Regex(pattern: '/^\p{L}+$/u', message: 'Le nom doit contenir uniquement des lettres.')]
    private ?string $lastName = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Renseigne ton prénom.')]
    #[Assert\Length(max: 255)]
    #[Assert\Regex(pattern: '/^\p{L}+$/u', message: 'Le prénom doit contenir uniquement des lettres.')]
    private ?string $firstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Email(message: 'Renseigne une adresse e-mail valide.')]
    #[Assert\Length(max: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Regex(pattern: '/^[0-9]+$/', message: 'Le téléphone doit contenir uniquement des chiffres.')]
    #[Assert\Length(max: 10)]
    private ?string $phone = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Renseigne ton message.')]
    #[Assert\Length(max: 1000)]
    private ?string $message = null;

    #[Assert\Callback]
    public function validateContactDetails(ExecutionContextInterface $context): void
    {
        if (!$this->email && !$this->phone) {
            $context->buildViolation('Renseigne au moins une adresse e-mail ou un numéro de téléphone.')->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }
}
