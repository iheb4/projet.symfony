<?php

namespace App\Entity;

use App\Repository\EquipeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EquipeRepository::class)]
#[UniqueEntity(fields: ['nom'], message: 'Une équipe porte déjà ce nom.')]
class Equipe
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Donnez un nom à l’équipe.')]
    #[Assert\Length(max: 100)]
    private ?string $nom = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateCreation;

    /** Association Équipe (0..*) — (1..1) TypeÉquipe. */
    #[ORM\ManyToOne(inversedBy: 'equipes')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?TypeEquipe $typeEquipe = null;

    /**
     * Composition Équipe (1..1) ◆— (0..*) User : un utilisateur
     * appartient toujours à une équipe.
     *
     * @var Collection<int, User>
     */
    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'equipe', cascade: ['persist'])]
    private Collection $membres;

    /**
     * Association « dev » : projets développés par l'équipe.
     *
     * @var Collection<int, Projet>
     */
    #[ORM\OneToMany(targetEntity: Projet::class, mappedBy: 'equipe')]
    private Collection $projets;

    /**
     * Association « approuver » : projets approuvés par une équipe jury.
     *
     * @var Collection<int, Projet>
     */
    #[ORM\OneToMany(targetEntity: Projet::class, mappedBy: 'jury')]
    private Collection $projetsApprouves;

    /** @var Collection<int, Reglement> */
    #[ORM\OneToMany(targetEntity: Reglement::class, mappedBy: 'equipe')]
    private Collection $reglements;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->membres = new ArrayCollection();
        $this->projets = new ArrayCollection();
        $this->projetsApprouves = new ArrayCollection();
        $this->reglements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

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

    public function getDateCreation(): \DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function getTypeEquipe(): ?TypeEquipe
    {
        return $this->typeEquipe;
    }

    public function setTypeEquipe(TypeEquipe $typeEquipe): static
    {
        $this->typeEquipe = $typeEquipe;

        return $this;
    }

    public function estDeType(string $code): bool
    {
        return $this->typeEquipe?->getCode() === $code;
    }

    /** @return Collection<int, User> */
    public function getMembres(): Collection
    {
        return $this->membres;
    }

    public function addMembre(User $user): static
    {
        if (!$this->membres->contains($user)) {
            $this->membres->add($user);
            $user->setEquipe($this);
        }

        return $this;
    }

    /** @return Collection<int, Projet> */
    public function getProjets(): Collection
    {
        return $this->projets;
    }

    /** @return Collection<int, Projet> */
    public function getProjetsApprouves(): Collection
    {
        return $this->projetsApprouves;
    }

    /** @return Collection<int, Reglement> */
    public function getReglements(): Collection
    {
        return $this->reglements;
    }

    public function __toString(): string
    {
        return $this->nom ?? '';
    }
}
