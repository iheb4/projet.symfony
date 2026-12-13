<?php

namespace App\Entity;

use App\Enum\StatutProjet;
use App\Enum\TypeSubvention;
use App\Repository\ProjetRepository;
use App\Service\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProjetRepository::class)]
class Projet
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Donnez un titre au projet.')]
    #[Assert\Length(min: 5, max: 150, minMessage: 'Le titre doit contenir au moins {{ limit }} caractères.')]
    private ?string $titre = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Décrivez le projet.')]
    #[Assert\Length(min: 30, minMessage: 'La description doit contenir au moins {{ limit }} caractères.')]
    private ?string $description = null;

    /** Objectif de financement, en TND. */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    #[Assert\NotBlank(message: 'Indiquez le montant recherché.')]
    #[Assert\Range(min: 100, max: 1000000, notInRangeMessage: 'Le montant doit être compris entre {{ min }} et {{ max }} TND.')]
    private ?string $montant = null;

    /** Durée de la collecte, en jours, à partir de l'approbation. */
    #[ORM\Column]
    #[Assert\NotBlank(message: 'Indiquez la durée.')]
    #[Assert\Range(min: 7, max: 180, notInRangeMessage: 'La durée doit être comprise entre {{ min }} et {{ max }} jours.')]
    private ?int $duree = 30;

    #[ORM\Column(length: 20, enumType: StatutProjet::class)]
    private StatutProjet $status = StatutProjet::BROUILLON;

    #[ORM\Column]
    private bool $approuved = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $approuvedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateCreation;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    /** Association « créer » : User (1..1) — (0..*) Projet. */
    #[ORM\ManyToOne(inversedBy: 'projets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createur = null;

    /** Association « dev » : Équipe (1..1) — (0..*) Projet. */
    #[ORM\ManyToOne(inversedBy: 'projets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Equipe $equipe = null;

    /** Association « approuver » : équipe jury (0..1) — (0..*) Projet. */
    #[ORM\ManyToOne(inversedBy: 'projetsApprouves')]
    private ?Equipe $jury = null;

    /** @var Collection<int, Subvention> */
    #[ORM\OneToMany(targetEntity: Subvention::class, mappedBy: 'projet')]
    #[ORM\OrderBy(['dateSubvention' => 'DESC'])]
    private Collection $subventions;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'projet', cascade: ['remove'])]
    #[ORM\OrderBy(['dateReview' => 'DESC'])]
    private Collection $reviews;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->subventions = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): static
    {
        $this->titre = null === $titre ? null : trim($titre);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getMontant(): ?string
    {
        return $this->montant;
    }

    public function setMontant(string|float|int|null $montant): static
    {
        $this->montant = null === $montant ? null : number_format((float) $montant, 2, '.', '');

        return $this;
    }

    public function getDuree(): ?int
    {
        return $this->duree;
    }

    public function setDuree(?int $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function getStatus(): StatutProjet
    {
        return $this->status;
    }

    public function setStatus(StatutProjet $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isApprouved(): bool
    {
        return $this->approuved;
    }

    public function getApprouvedAt(): ?\DateTimeImmutable
    {
        return $this->approuvedAt;
    }

    /** Enregistre l'approbation du projet par une équipe jury. */
    public function approuver(Equipe $jury, ?\DateTimeImmutable $date = null): void
    {
        $this->jury = $jury;
        $this->approuved = true;
        $this->approuvedAt = $date ?? new \DateTimeImmutable();
        $this->status = StatutProjet::APPROUVE;
    }

    public function refuser(Equipe $jury): void
    {
        $this->jury = $jury;
        $this->approuved = false;
        $this->approuvedAt = null;
        $this->status = StatutProjet::REJETE;
    }

    public function getDateCreation(): \DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $date): static
    {
        $this->dateCreation = $date;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getCreateur(): ?User
    {
        return $this->createur;
    }

    public function setCreateur(User $createur): static
    {
        $this->createur = $createur;

        return $this;
    }

    public function getEquipe(): ?Equipe
    {
        return $this->equipe;
    }

    public function setEquipe(Equipe $equipe): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    public function getJury(): ?Equipe
    {
        return $this->jury;
    }

    /** @return Collection<int, Subvention> */
    public function getSubventions(): Collection
    {
        return $this->subventions;
    }

    public function addSubvention(Subvention $subvention): static
    {
        if (!$this->subventions->contains($subvention)) {
            $this->subventions->add($subvention);
        }

        return $this;
    }

    public function removeSubvention(Subvention $subvention): static
    {
        $this->subventions->removeElement($subvention);

        return $this;
    }

    /** @return Collection<int, Review> */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    /* ------------------------------------------------------------------
     * Valeurs calculées à partir des subventions payées
     * ---------------------------------------------------------------- */

    /** @return list<Subvention> */
    public function getSubventionsPayees(): array
    {
        return array_values($this->subventions->filter(static fn (Subvention $s): bool => $s->isPayee())->toArray());
    }

    public function getMontantCollecte(?TypeSubvention $type = null): float
    {
        $cents = 0;
        foreach ($this->getSubventionsPayees() as $subvention) {
            if (null === $type || $subvention->getTypeSubvention() === $type) {
                $cents += Money::toCents($subvention->getMontant());
            }
        }

        return $cents / 100;
    }

    public function getMontantDon(): float
    {
        return $this->getMontantCollecte(TypeSubvention::GRATUIT);
    }

    public function getMontantCredit(): float
    {
        return $this->getMontantCollecte(TypeSubvention::CREDIT);
    }

    public function getResteAFinancer(): float
    {
        return max(0, Money::toCents($this->montant) - Money::toCents($this->getMontantCollecte())) / 100;
    }

    public function getPourcentage(): int
    {
        $objectif = Money::toCents($this->montant);

        return $objectif > 0 ? (int) floor(Money::toCents($this->getMontantCollecte()) * 100 / $objectif) : 0;
    }

    public function getNombreDonneurs(): int
    {
        $ids = [];
        foreach ($this->getSubventionsPayees() as $subvention) {
            $ids[$subvention->getUser()?->getId()] = true;
        }

        return \count($ids);
    }

    public function getDateFin(): ?\DateTimeImmutable
    {
        return $this->approuvedAt?->modify('+'.$this->duree.' days');
    }

    public function getJoursRestants(): int
    {
        $fin = $this->getDateFin();
        if (null === $fin) {
            return (int) $this->duree;
        }

        $secondes = $fin->getTimestamp() - time();

        return $secondes > 0 ? (int) ceil($secondes / 86400) : 0;
    }

    public function isEchu(): bool
    {
        return null !== $this->getDateFin() && $this->getDateFin() <= new \DateTimeImmutable();
    }

    /** Vrai si le projet peut recevoir de nouvelles subventions. */
    public function isOuvertAuFinancement(): bool
    {
        return StatutProjet::APPROUVE === $this->status && !$this->isEchu() && $this->getResteAFinancer() > 0;
    }

    /** Un projet approuvé est visible par tous. */
    public function isPublic(): bool
    {
        return $this->approuved;
    }

    public function __toString(): string
    {
        return $this->titre ?? '';
    }
}
