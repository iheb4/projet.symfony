<?php

namespace App\Entity;

use App\Repository\ReglementRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Règlement : remboursement (total ou partiel) d'un crédit par l'équipe
 * qui développe le projet.
 */
#[ORM\Entity(repositoryClass: ReglementRepository::class)]
class Reglement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $montantReg;

    #[ORM\Column]
    private \DateTimeImmutable $dateReglement;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference;

    /** Subvention (1..1) — (0..*) Règlement. */
    #[ORM\ManyToOne(inversedBy: 'reglements')]
    #[ORM\JoinColumn(nullable: false)]
    private Subvention $subvention;

    /** Équipe (1..1) — (0..*) Règlement. */
    #[ORM\ManyToOne(inversedBy: 'reglements')]
    #[ORM\JoinColumn(nullable: false)]
    private Equipe $equipe;

    public function __construct(Subvention $subvention, Equipe $equipe, string|float $montantReg, ?\DateTimeImmutable $date = null)
    {
        $this->subvention = $subvention;
        $this->equipe = $equipe;
        $this->montantReg = number_format((float) $montantReg, 2, '.', '');
        $this->dateReglement = $date ?? new \DateTimeImmutable();
        $this->reference = 'REG-'.$this->dateReglement->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $subvention->addReglement($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMontantReg(): string
    {
        return $this->montantReg;
    }

    public function getDateReglement(): \DateTimeImmutable
    {
        return $this->dateReglement;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getSubvention(): Subvention
    {
        return $this->subvention;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }
}
