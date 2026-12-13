<?php

namespace App\Entity;

use App\Enum\TypeSubvention;
use App\Repository\SubventionRepository;
use App\Service\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SubventionRepository::class)]
class Subvention
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $montant;

    #[ORM\Column(length: 10, enumType: TypeSubvention::class)]
    private TypeSubvention $typeSubvention;

    #[ORM\Column]
    private \DateTimeImmutable $dateSubvention;

    /** User (1..1) — (0..*) Subvention. */
    #[ORM\ManyToOne(inversedBy: 'subventions')]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    /** Projet (1..1) — (0..*) Subvention. */
    #[ORM\ManyToOne(inversedBy: 'subventions')]
    #[ORM\JoinColumn(nullable: false)]
    private Projet $projet;

    /** Subvention (1..1) — (0..1) Paiement. */
    #[ORM\OneToOne(targetEntity: Paiement::class, mappedBy: 'subvention', cascade: ['persist', 'remove'])]
    private ?Paiement $paiement = null;

    /** @var Collection<int, Reglement> Subvention (1..1) — (0..*) Règlement. */
    #[ORM\OneToMany(targetEntity: Reglement::class, mappedBy: 'subvention', cascade: ['persist'])]
    #[ORM\OrderBy(['dateReglement' => 'DESC'])]
    private Collection $reglements;

    public function __construct(User $user, Projet $projet, string|float $montant, TypeSubvention $type)
    {
        $this->user = $user;
        $this->projet = $projet;
        $this->montant = number_format((float) $montant, 2, '.', '');
        $this->typeSubvention = $type;
        $this->dateSubvention = new \DateTimeImmutable();
        $this->reglements = new ArrayCollection();
        $projet->addSubvention($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMontant(): string
    {
        return $this->montant;
    }

    public function getTypeSubvention(): TypeSubvention
    {
        return $this->typeSubvention;
    }

    public function getDateSubvention(): \DateTimeImmutable
    {
        return $this->dateSubvention;
    }

    public function setDateSubvention(\DateTimeImmutable $date): static
    {
        $this->dateSubvention = $date;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getProjet(): Projet
    {
        return $this->projet;
    }

    public function getPaiement(): ?Paiement
    {
        return $this->paiement;
    }

    public function attacherPaiement(Paiement $paiement): void
    {
        $this->paiement = $paiement;
    }

    public function isPayee(): bool
    {
        return null !== $this->paiement;
    }

    public function isCredit(): bool
    {
        return TypeSubvention::CREDIT === $this->typeSubvention;
    }

    /** @return Collection<int, Reglement> */
    public function getReglements(): Collection
    {
        return $this->reglements;
    }

    public function addReglement(Reglement $reglement): void
    {
        if (!$this->reglements->contains($reglement)) {
            $this->reglements->add($reglement);
        }
    }

    public function getMontantRembourse(): float
    {
        $cents = 0;
        foreach ($this->reglements as $reglement) {
            $cents += Money::toCents($reglement->getMontantReg());
        }

        return $cents / 100;
    }

    /** Ce que l'équipe doit encore au donneur (uniquement pour un crédit payé). */
    public function getResteARembourser(): float
    {
        if (!$this->isCredit() || !$this->isPayee()) {
            return 0.0;
        }

        return max(0, Money::toCents($this->montant) - Money::toCents($this->getMontantRembourse())) / 100;
    }

    public function isRemboursee(): bool
    {
        return $this->isCredit() && $this->isPayee() && 0.0 === $this->getResteARembourser();
    }

    public function getPourcentageRembourse(): int
    {
        $total = Money::toCents($this->montant);

        return $total > 0 ? (int) floor(Money::toCents($this->getMontantRembourse()) * 100 / $total) : 0;
    }
}
