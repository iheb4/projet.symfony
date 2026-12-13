<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indiquez votre prénom.')]
    #[Assert\Length(max: 80)]
    private ?string $prenom = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indiquez votre nom.')]
    #[Assert\Length(max: 80)]
    private ?string $nom = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Indiquez votre adresse e-mail.')]
    #[Assert\Email(message: 'Cette adresse e-mail n’est pas valide.')]
    private ?string $email = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateInscription;

    /** Composition : chaque utilisateur appartient à une et une seule équipe (1..1). */
    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Equipe $equipe = null;

    /** @var Collection<int, Projet> association « créer » */
    #[ORM\OneToMany(targetEntity: Projet::class, mappedBy: 'createur')]
    private Collection $projets;

    /** @var Collection<int, Subvention> */
    #[ORM\OneToMany(targetEntity: Subvention::class, mappedBy: 'user')]
    private Collection $subventions;

    public function __construct()
    {
        $this->dateInscription = new \DateTimeImmutable();
        $this->projets = new ArrayCollection();
        $this->subventions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = trim($prenom);

        return $this;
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

    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function getInitiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->prenom, 0, 1).mb_substr((string) $this->nom, 0, 1));
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /** Le rôle de sécurité découle du type de l'équipe (ROLE_ADMIN, ROLE_JURY, ...). */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        $code = $this->equipe?->getTypeEquipe()?->getCode();
        if (null !== $code) {
            $roles[] = 'ROLE_'.$code;
        }

        return $roles;
    }

    public function getRoleCode(): string
    {
        return $this->equipe?->getTypeEquipe()?->getCode() ?? '';
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /** Augmente à chaque révocation : les sessions et jetons plus anciens sont refusés. */
    #[ORM\Column(options: ['default' => 0])]
    private int $versionSession = 0;

    public function getVersionSession(): int
    {
        return $this->versionSession;
    }

    public function revoquerSessions(): void
    {
        ++$this->versionSession;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    /** Seules les données d'authentification sont gardées en session. */
    public function __serialize(): array
    {
        return [
            "\0".self::class."\0id" => $this->id,
            "\0".self::class."\0email" => $this->email,
            "\0".self::class."\0password" => hash('crc32c', (string) $this->password),
        ];
    }

    public function getDateInscription(): \DateTimeImmutable
    {
        return $this->dateInscription;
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

    /** @return Collection<int, Projet> */
    public function getProjets(): Collection
    {
        return $this->projets;
    }

    /** @return Collection<int, Subvention> */
    public function getSubventions(): Collection
    {
        return $this->subventions;
    }

    public function __toString(): string
    {
        return $this->getNomComplet();
    }
}
