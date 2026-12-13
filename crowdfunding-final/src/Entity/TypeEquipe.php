<?php

namespace App\Entity;

use App\Repository\TypeEquipeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Type d'une équipe. Il détermine le rôle de tous ses membres :
 * admin, jury, développeur ou donneur.
 */
#[ORM\Entity(repositoryClass: TypeEquipeRepository::class)]
class TypeEquipe
{
    public const ADMIN = 'ADMIN';
    public const JURY = 'JURY';
    public const DEV = 'DEV';
    public const DONNEUR = 'DONNEUR';

    public const LIBELLES = [
        self::ADMIN => 'Administration',
        self::JURY => 'Jury',
        self::DEV => 'Développeurs',
        self::DONNEUR => 'Donneurs',
    ];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $code;

    #[ORM\Column(length: 60)]
    private string $libelle;

    /** @var Collection<int, Equipe> */
    #[ORM\OneToMany(targetEntity: Equipe::class, mappedBy: 'typeEquipe')]
    private Collection $equipes;

    public function __construct(string $code, ?string $libelle = null)
    {
        $this->code = $code;
        $this->libelle = $libelle ?? self::LIBELLES[$code] ?? $code;
        $this->equipes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    /** @return Collection<int, Equipe> */
    public function getEquipes(): Collection
    {
        return $this->equipes;
    }

    public function __toString(): string
    {
        return $this->libelle;
    }
}
