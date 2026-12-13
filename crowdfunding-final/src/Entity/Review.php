<?php

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Avis sur un projet : évaluation du jury ou retour d'un donneur. */
#[ORM\Entity(repositoryClass: ReviewRepository::class)]
class Review
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'smallint')]
    #[Assert\NotNull(message: 'Choisissez une note.')]
    #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'La note va de 1 à 5.')]
    private ?int $note = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Écrivez votre avis.')]
    #[Assert\Length(max: 2000, maxMessage: 'Votre avis ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $contenu = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateReview;

    #[ORM\Column]
    private bool $visible = true;

    /** Projet (1..1) — (0..*) Review. */
    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    private Projet $projet;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $auteur;

    public function __construct(Projet $projet, User $auteur)
    {
        $this->projet = $projet;
        $this->auteur = $auteur;
        $this->dateReview = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNote(): ?int
    {
        return $this->note;
    }

    public function setNote(?int $note): static
    {
        $this->note = $note;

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

    public function getDateReview(): \DateTimeImmutable
    {
        return $this->dateReview;
    }

    public function setDateReview(\DateTimeImmutable $date): static
    {
        $this->dateReview = $date;

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function setVisible(bool $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function getProjet(): Projet
    {
        return $this->projet;
    }

    public function getAuteur(): User
    {
        return $this->auteur;
    }

    public function isDuJury(): bool
    {
        return TypeEquipe::JURY === $this->auteur->getRoleCode();
    }
}
