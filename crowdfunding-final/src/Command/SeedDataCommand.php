<?php

namespace App\Command;

use App\Entity\Equipe;
use App\Entity\Message;
use App\Entity\Paiement;
use App\Entity\Projet;
use App\Entity\Reglement;
use App\Entity\Review;
use App\Entity\Subvention;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Enum\MethodePaiement;
use App\Enum\StatutProjet;
use App\Enum\TypeSubvention;
use App\Repository\EquipeRepository;
use App\Repository\TypeEquipeRepository;
use App\Service\ProjetsDemo;
use App\Repository\UserRepository;
use App\Service\ComptesDemo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:seed', description: 'Crée les données de démonstration (dates relatives à aujourd’hui)')]
class SeedDataCommand extends Command
{
    /** @var array<string, User> */
    private array $users = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ComptesDemo $comptes,
        private readonly UserRepository $userRepository,
        private readonly EquipeRepository $equipes,
        private readonly TypeEquipeRepository $types,
        private readonly ProjetsDemo $projetsDemo,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->userRepository->count([]) > 0) {
            $io->note('La base contient déjà des comptes : rien n’a été ajouté.');

            return Command::SUCCESS;
        }

        $this->creerEquipesEtComptes();
        $this->creerProjets();
        $this->creerMessages();
        // Un mot de passe aléatoire et différent pour chaque compte.
        $fichier = $this->comptes->renouveler(array_values($this->users));
        $this->em->flush();
        $this->projetsDemo->ajouter();

        $io->success('Données de démonstration créées.');
        $io->note('Les mots de passe des comptes sont dans '.$fichier);

        return Command::SUCCESS;
    }

    private function creerEquipesEtComptes(): void
    {
        $definitions = [
            ['admin', 'Administration', TypeEquipe::ADMIN, 'Gère la plateforme, les comptes et les équipes.', [
                ['admin', 'Mehdi', 'Trabelsi'],
            ]],
            ['jury', 'Jury académique', TypeEquipe::JURY, 'Examine les projets avant leur mise en ligne.', [
                ['jury', 'Amira', 'Gharbi'],
                ['walid', 'Walid', 'Chaabane'],
            ]],
            ['soleil', 'Équipe Soleil', TypeEquipe::DEV, 'Étudiants en génie électrique à Gabès : énergie et robotique.', [
                ['dev', 'Yasmine', 'Mansour'],
                ['karim', 'Karim', 'Ben Youssef'],
            ]],
            ['oasis', 'Équipe Oasis', TypeEquipe::DEV, 'Projets pour les oasis et les villages du Sud.', [
                ['nour', 'Nour', 'Haddad'],
                ['bilel', 'Bilel', 'Sassi'],
            ]],
            ['sejnane', 'Équipe Sejnane', TypeEquipe::DEV, 'Artisanat et environnement dans le Nord-Ouest.', [
                ['aziz', 'Aziz', 'Jebali'],
            ]],
        ];

        foreach ($definitions as [, $nom, $type, $description, $membres]) {
            $equipe = (new Equipe())->setNom($nom)->setDescription($description)->setTypeEquipe($this->types->obtenir($type));
            $this->em->persist($equipe);
            foreach ($membres as [$cle, $prenom, $famille]) {
                $this->creerUtilisateur($cle, $prenom, $famille, $equipe);
            }
        }

        $communaute = $this->equipes->communauteDonneurs();
        foreach ([['donneur', 'Salma', 'Riahi'], ['youssef', 'Youssef', 'Ayari'], ['ines', 'Ines', 'Khelifi'], ['leila', 'Leila', 'Bouzid']] as [$cle, $prenom, $famille]) {
            $this->creerUtilisateur($cle, $prenom, $famille, $communaute);
        }
    }

    private function creerUtilisateur(string $cle, string $prenom, string $nom, Equipe $equipe): void
    {
        $user = (new User())->setPrenom($prenom)->setNom($nom)->setEmail($cle.'@crowdfund.local');
        $equipe->addMembre($user);
        $this->em->persist($user);
        $this->users[$cle] = $user;
    }

    private function creerProjets(): void
    {
        $solaire = $this->projet('dev', 'Station solaire pour le lycée de Gabès', 12000, 60, 'solaire', 25,
            "Notre lycée subit des coupures de courant pendant les examens. Nous voulons installer 24 panneaux solaires sur le toit et une batterie pour la salle informatique.\n\nLe budget couvre les panneaux, l’onduleur, la batterie et l’installation par un électricien agréé. Les économies sur la facture serviront à rembourser les crédits.");
        $this->approuver($solaire, 'jury', 18, 5, 'Projet utile et bien chiffré. L’équipe prévoit le remboursement grâce aux économies d’électricité.');
        $this->subventions($solaire, [
            ['donneur', 500, TypeSubvention::GRATUIT, 16, MethodePaiement::CARTE],
            ['youssef', 3000, TypeSubvention::CREDIT, 15, MethodePaiement::VIREMENT],
            ['ines', 250, TypeSubvention::GRATUIT, 11, MethodePaiement::D17],
            ['leila', 2500, TypeSubvention::CREDIT, 8, MethodePaiement::E_DINAR],
            ['youssef', 1200, TypeSubvention::GRATUIT, 3, MethodePaiement::CARTE],
        ]);
        $this->avis($solaire, 'donneur', 5, 'Très concret. J’ai hâte de voir les premiers panneaux sur le toit.', 6);

        $irrigation = $this->projet('nour', 'Irrigation goutte-à-goutte à l’oasis de Chenini', 9000, 45, 'oasis', 14,
            "L’oasis maritime de Chenini perd beaucoup d’eau avec l’irrigation par submersion. Nous équipons cinq parcelles pilotes en goutte-à-goutte, avec des capteurs d’humidité faits par notre équipe.\n\nLes agriculteurs partenaires remboursent les crédits sur deux saisons de récolte.");
        $this->approuver($irrigation, 'walid', 10, 4, 'Bon impact sur l’eau. Suivre la consommation avant et après sur chaque parcelle.');
        $this->subventions($irrigation, [
            ['donneur', 300, TypeSubvention::GRATUIT, 9, MethodePaiement::D17],
            ['ines', 150, TypeSubvention::GRATUIT, 8, MethodePaiement::CARTE],
            ['leila', 2000, TypeSubvention::CREDIT, 6, MethodePaiement::VIREMENT],
            ['youssef', 600, TypeSubvention::GRATUIT, 4, MethodePaiement::E_DINAR],
            ['donneur', 1000, TypeSubvention::CREDIT, 2, MethodePaiement::CARTE],
        ]);
        $this->avis($irrigation, 'ines', 4, 'L’idée est bonne. Partagez les mesures d’eau économisée !', 3);
        // Un engagement pas encore payé, pour la démonstration.
        $attente = new Subvention($this->users['donneur'], $irrigation, 100, TypeSubvention::GRATUIT);
        $this->em->persist($attente);

        $poterie = $this->projet('aziz', 'Atelier de poterie à Sejnane', 6000, 30, 'poterie', 48,
            "Les potières de Sejnane travaillent chez elles avec peu de matériel. L’atelier partagé leur offrira un four, deux tours et un coin d’exposition pour les visiteurs.\n\nLes ventes de l’atelier remboursent les crédits.");
        $this->approuver($poterie, 'jury', 40, 5, 'Valorise un savoir-faire reconnu et crée un revenu durable.');
        $financements = $this->subventions($poterie, [
            ['donneur', 2500, TypeSubvention::CREDIT, 36, MethodePaiement::VIREMENT],
            ['youssef', 1500, TypeSubvention::GRATUIT, 33, MethodePaiement::CARTE],
            ['ines', 1200, TypeSubvention::CREDIT, 28, MethodePaiement::D17],
            ['leila', 800, TypeSubvention::GRATUIT, 22, MethodePaiement::E_DINAR],
        ]);
        $poterie->setStatus(StatutProjet::FINANCE);
        $this->regler($financements[0], 1000, 12);
        $this->regler($financements[0], 500, 3);
        $this->regler($financements[2], 1200, 5);
        $this->avis($poterie, 'youssef', 5, 'Des pièces magnifiques, et l’équipe envoie des nouvelles chaque semaine.', 15);

        $bibliotheque = $this->projet('bilel', 'Bibliothèque mobile pour les villages de Médenine', 5000, 40, 'bibliotheque', 22,
            "Plusieurs villages sont loin de toute bibliothèque. Nous aménageons une camionnette avec 800 livres et un coin lecture, qui passera chaque semaine dans les écoles primaires.");
        $this->approuver($bibliotheque, 'jury', 15, 4, 'Besoin réel. Prévoir le budget carburant de la première année.');
        $this->subventions($bibliotheque, [
            ['ines', 200, TypeSubvention::GRATUIT, 12, MethodePaiement::CARTE],
            ['leila', 1000, TypeSubvention::GRATUIT, 7, MethodePaiement::VIREMENT],
        ]);

        $robotique = $this->projet('dev', 'Club de robotique au collège', 3500, 45, 'robotique', 3,
            "Nous voulons ouvrir un club de robotique au collège : dix kits Arduino, des capteurs, une imprimante 3D partagée et des ateliers chaque samedi animés par notre équipe.");
        $robotique->setStatus(StatutProjet::EN_ATTENTE);

        $reboisement = $this->projet('aziz', 'Reboisement des collines d’Aïn Draham', 4000, 60, 'reboisement', 5,
            "Après les incendies, nous plantons 2 000 jeunes chênes avec les écoles de la région, puis nous les arrosons et les suivons pendant deux ans.");
        $reboisement->setStatus(StatutProjet::EN_ATTENTE);

        $covoiturage = $this->projet('karim', 'Application de covoiturage étudiant', 2000, 30, 'application', 30,
            "Une application mobile pour organiser les trajets des étudiants entre Gabès, Médenine et Sfax, avec réservation et notes des conducteurs.");
        $covoiturage->refuser($this->users['jury']->getEquipe());
        $this->avis($covoiturage, 'jury', 2, 'Le budget n’explique pas le coût du serveur ni la sécurité des passagers. Détaillez ces deux points et renvoyez le projet.', 26);

        $velos = $this->projet('dev', 'Atelier de réparation de vélos', 1500, 30, null, 1,
            "Un petit atelier solidaire près de la faculté pour réparer les vélos des étudiants et en prêter à ceux qui n’en ont pas.");
        $velos->setStatus(StatutProjet::BROUILLON);
    }

    private function projet(string $auteur, string $titre, int $montant, int $duree, ?string $image, int $joursCreation, string $description): Projet
    {
        $createur = $this->users[$auteur];
        $projet = (new Projet())
            ->setTitre($titre)
            ->setDescription($description)
            ->setMontant($montant)
            ->setDuree($duree)
            ->setImage(null === $image ? null : 'img/covers/'.$image.'.svg')
            ->setCreateur($createur)
            ->setEquipe($createur->getEquipe())
            ->setDateCreation($this->ilYA($joursCreation));
        $this->em->persist($projet);

        return $projet;
    }

    private function approuver(Projet $projet, string $jure, int $jours, int $note, string $commentaire): void
    {
        $projet->approuver($this->users[$jure]->getEquipe(), $this->ilYA($jours));
        $this->avis($projet, $jure, $note, $commentaire, $jours);
    }

    /**
     * @param list<array{string, int, TypeSubvention, int, MethodePaiement}> $lignes
     *
     * @return list<Subvention>
     */
    private function subventions(Projet $projet, array $lignes): array
    {
        $resultat = [];
        foreach ($lignes as [$donneur, $montant, $type, $jours, $methode]) {
            $date = $this->ilYA($jours);
            $subvention = (new Subvention($this->users[$donneur], $projet, $montant, $type))->setDateSubvention($date);
            $this->em->persist($subvention);
            $this->em->persist(new Paiement($subvention, $methode, $date));
            $resultat[] = $subvention;
        }

        return $resultat;
    }

    private function regler(Subvention $subvention, int $montant, int $jours): void
    {
        $this->em->persist(new Reglement($subvention, $subvention->getProjet()->getEquipe(), $montant, $this->ilYA($jours)));
    }

    private function avis(Projet $projet, string $auteur, int $note, string $contenu, int $jours): void
    {
        $avis = (new Review($projet, $this->users[$auteur]))
            ->setNote($note)
            ->setContenu($contenu)
            ->setDateReview($this->ilYA($jours));
        $this->em->persist($avis);
    }

    private function creerMessages(): void
    {
        $messages = [
            ['donneur', 'dev', 'À propos de « Station solaire pour le lycée de Gabès »', "Bonjour,\nQuand les panneaux seront-ils installés ? Je passe souvent devant le lycée.", 5, true],
            ['dev', 'donneur', 'Re : À propos de « Station solaire pour le lycée de Gabès »', "Bonjour Salma,\nL’installation est prévue dès que l’objectif est atteint, avant les examens du printemps. Merci pour votre don !", 4, false],
            ['jury', 'dev', 'Votre projet de robotique', "Bonjour Yasmine,\nPouvez-vous préciser qui animera les ateliers pendant les examens ?", 1, false],
            ['youssef', 'dev', 'Crédit et calendrier', "Bonjour, à partir de quel mois commencent les règlements de mon crédit ?", 2, false],
        ];
        foreach ($messages as [$de, $a, $sujet, $contenu, $jours, $lu]) {
            $message = (new Message($this->users[$de]))
                ->setDestinataire($this->users[$a])
                ->setSujet($sujet)
                ->setContenu($contenu)
                ->setDateEnvoi($this->ilYA($jours));
            if ($lu) {
                $message->marquerLu();
            }
            $this->em->persist($message);
        }
    }

    private function ilYA(int $jours): \DateTimeImmutable
    {
        return new \DateTimeImmutable(sprintf('-%d days -%d minutes', $jours, random_int(5, 600)));
    }
}
