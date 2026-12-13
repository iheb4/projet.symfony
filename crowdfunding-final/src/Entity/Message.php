<?php

namespace App\Entity;

use App\Repository\MessageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
class Message
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Ajoutez un objet.')]
    #[Assert\Length(max: 150)]
    private ?string $sujet = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Le message est vide.')]
    #[Assert\Length(max: 3000)]
    private ?string $contenu = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateEnvoi;

    #[ORM\Column]
    private bool $lu = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $expediteur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un destinataire.')]
    private ?User $destinataire = null;

    public function __construct(User $expediteur)
    {
        $this->expediteur = $expediteur;
        $this->dateEnvoi = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSujet(): ?string
    {
        return $this->sujet;
    }

    public function setSujet(?string $sujet): static
    {
        $this->sujet = $sujet;

        return $this;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(?string $contenu): static
    {
        $this->contenu = $contenu;

        return $this;
    }

    public function getDateEnvoi(): \DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    public function setDateEnvoi(\DateTimeImmutable $date): static
    {
        $this->dateEnvoi = $date;

        return $this;
    }

    public function isLu(): bool
    {
        return $this->lu;
    }

    public function marquerLu(): void
    {
        $this->lu = true;
    }

    public function getExpediteur(): User
    {
        return $this->expediteur;
    }

    public function getDestinataire(): ?User
    {
        return $this->destinataire;
    }

    public function setDestinataire(?User $destinataire): static
    {
        $this->destinataire = $destinataire;

        return $this;
    }
}
