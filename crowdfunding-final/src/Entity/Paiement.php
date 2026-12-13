<?php

namespace App\Entity;

use App\Enum\MethodePaiement;
use Doctrine\ORM\Mapping as ORM;

/** Paiement (simulé) d'une subvention par le donneur. */
#[ORM\Entity]
class Paiement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $montant;

    #[ORM\Column(length: 20, enumType: MethodePaiement::class)]
    private MethodePaiement $methode;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference;

    #[ORM\Column]
    private \DateTimeImmutable $datePaiement;

    #[ORM\OneToOne(inversedBy: 'paiement')]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private Subvention $subvention;

    public function __construct(Subvention $subvention, MethodePaiement $methode, ?\DateTimeImmutable $date = null)
    {
        $this->subvention = $subvention;
        $this->montant = $subvention->getMontant();
        $this->methode = $methode;
        $this->datePaiement = $date ?? new \DateTimeImmutable();
        $this->reference = 'PAY-'.$this->datePaiement->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $subvention->attacherPaiement($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMontant(): string
    {
        return $this->montant;
    }

    public function getMethode(): MethodePaiement
    {
        return $this->methode;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getDatePaiement(): \DateTimeImmutable
    {
        return $this->datePaiement;
    }

    public function getSubvention(): Subvention
    {
        return $this->subvention;
    }
}
