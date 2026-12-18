<?php

namespace App\Service;

use App\Entity\Paiement;
use App\Entity\Projet;
use App\Entity\Review;
use App\Entity\Subvention;
use App\Entity\User;
use App\Enum\MethodePaiement;
use App\Enum\StatutProjet;
use App\Enum\TypeSubvention;
use App\Repository\ProjetRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Projets de démonstration supplémentaires (approuvés, avec dons et crédits).
 * Chaque projet n'est ajouté que si aucun projet ne porte déjà ce titre :
 * on peut donc relancer l'ajout sans créer de doublons.
 */
final class ProjetsDemo
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly ProjetRepository $projets,
    ) {
    }

    /** @return int nombre de projets ajoutés */
    public function ajouter(): int
    {
        $ajoutes = 0;
        foreach ($this->definitions() as $d) {
            if (null !== $this->projets->findOneBy(['titre' => $d['titre']])) {
                continue;
            }
            $createur = $this->user($d['auteur']);
            $jure = $this->user($d['jure']);
            if (null === $createur || null === $jure || null === $createur->getEquipe() || null === $jure->getEquipe()) {
                continue;
            }

            $projet = (new Projet())
                ->setTitre($d['titre'])
                ->setDescription($d['description'])
                ->setMontant($d['montant'])
                ->setDuree($d['duree'])
                ->setImage('img/covers/'.$d['photo'].'.svg')
                ->setCreateur($createur)
                ->setEquipe($createur->getEquipe())
                ->setDateCreation($this->ilYA($d['cree']));
            $projet->approuver($jure->getEquipe(), $this->ilYA($d['approuve']));
            $this->em->persist($projet);
            $this->avis($projet, $jure, $d['note'], $d['commentaire'], $d['approuve']);

            $total = 0;
            foreach ($d['soutiens'] as [$email, $montant, $type, $jours, $methode]) {
                $donneur = $this->user($email);
                if (null === $donneur) {
                    continue;
                }
                $date = $this->ilYA($jours);
                $subvention = (new Subvention($donneur, $projet, $montant, $type))->setDateSubvention($date);
                $this->em->persist($subvention);
                $this->em->persist(new Paiement($subvention, $methode, $date));
                $total += $montant;
            }
            if ($total >= $d['montant']) {
                $projet->setStatus(StatutProjet::FINANCE);
            }
            ++$ajoutes;
        }
        $this->em->flush();

        return $ajoutes;
    }

    /** @return list<array<string, mixed>> */
    private function definitions(): array
    {
        $don = TypeSubvention::GRATUIT;
        $credit = TypeSubvention::CREDIT;

        return [
            [
                'titre' => 'Potager bio à l’école primaire de Midoun',
                'auteur' => 'nour', 'jure' => 'walid', 'photo' => 'potager',
                'montant' => 3000, 'duree' => 45, 'cree' => 16, 'approuve' => 12,
                'description' => "Les élèves de l’école de Midoun, à Djerba, vont cultiver leur propre potager : bacs surélevés, goutte-à-goutte, semences locales et un abri à outils.\n\nLes légumes iront à la cantine et les enfants apprendront à économiser l’eau.",
                'note' => 5, 'commentaire' => 'Projet éducatif simple, bien budgété et utile toute l’année.',
                'soutiens' => [
                    ['ines', 400, $don, 10, MethodePaiement::CARTE],
                    ['leila', 600, $don, 7, MethodePaiement::D17],
                    ['donneur', 250, $don, 4, MethodePaiement::E_DINAR],
                    ['youssef', 500, $credit, 2, MethodePaiement::VIREMENT],
                ],
            ],
            [
                'titre' => 'École de code pour les jeunes de Tataouine',
                'auteur' => 'karim', 'jure' => 'jury', 'photo' => 'codage',
                'montant' => 8000, 'duree' => 60, 'cree' => 20, 'approuve' => 15,
                'description' => "Douze semaines de formation gratuite au développement web pour trente jeunes : ordinateurs reconditionnés, connexion internet et formateurs de notre équipe.\n\nLes stagiaires réalisent à la fin un site pour une association de la ville.",
                'note' => 4, 'commentaire' => 'Bon impact sur l’emploi des jeunes. Prévoir le suivi des stagiaires après la formation.',
                'soutiens' => [
                    ['youssef', 1500, $credit, 13, MethodePaiement::VIREMENT],
                    ['leila', 800, $don, 11, MethodePaiement::CARTE],
                    ['donneur', 300, $don, 6, MethodePaiement::D17],
                    ['ines', 1000, $credit, 3, MethodePaiement::E_DINAR],
                ],
            ],
            [
                'titre' => 'Fab lab pour les enfants de Sfax',
                'auteur' => 'dev', 'jure' => 'walid', 'photo' => 'fablab',
                'montant' => 6500, 'duree' => 50, 'cree' => 12, 'approuve' => 9,
                'description' => "Un atelier de fabrication numérique ouvert le mercredi et le samedi : deux imprimantes 3D, une découpeuse laser et des ateliers pour les 8-14 ans, animés par des étudiants ingénieurs.",
                'note' => 4, 'commentaire' => 'Lieu et horaires bien définis. Préciser les règles de sécurité de la découpeuse.',
                'soutiens' => [
                    ['donneur', 700, $don, 8, MethodePaiement::CARTE],
                    ['ines', 1500, $credit, 5, MethodePaiement::VIREMENT],
                ],
            ],
            [
                'titre' => 'Énergie solaire pour le dispensaire de Matmata',
                'auteur' => 'karim', 'jure' => 'jury', 'photo' => 'dispensaire',
                'montant' => 10000, 'duree' => 60, 'cree' => 28, 'approuve' => 24,
                'description' => "Le dispensaire de Matmata perd régulièrement l’électricité, ce qui coupe le réfrigérateur des vaccins. Nous installons des panneaux solaires et une batterie pour garder la chaîne du froid.\n\nLes économies d’électricité remboursent les crédits.",
                'note' => 5, 'commentaire' => 'Besoin vital et devis détaillé. Projet prioritaire.',
                'soutiens' => [
                    ['leila', 3000, $credit, 22, MethodePaiement::VIREMENT],
                    ['youssef', 1200, $don, 18, MethodePaiement::CARTE],
                    ['donneur', 2000, $credit, 12, MethodePaiement::VIREMENT],
                    ['ines', 600, $don, 6, MethodePaiement::D17],
                    ['leila', 1000, $don, 1, MethodePaiement::E_DINAR],
                ],
            ],
            [
                'titre' => 'Filets et moteurs pour les pêcheurs de Kerkennah',
                'auteur' => 'aziz', 'jure' => 'walid', 'photo' => 'peche',
                'montant' => 7000, 'duree' => 40, 'cree' => 34, 'approuve' => 30,
                'description' => "Douze familles de pêcheurs artisanaux de Kerkennah veulent remplacer leurs filets usés et réviser les moteurs de leurs barques.\n\nLa coopérative rembourse les crédits avec les ventes du marché aux poissons.",
                'note' => 4, 'commentaire' => 'Remboursement crédible grâce à la coopérative.',
                'soutiens' => [
                    ['youssef', 2500, $credit, 28, MethodePaiement::VIREMENT],
                    ['donneur', 1000, $don, 25, MethodePaiement::CARTE],
                    ['ines', 1500, $credit, 19, MethodePaiement::D17],
                    ['leila', 2000, $credit, 9, MethodePaiement::VIREMENT],
                ],
            ],
            [
                'titre' => 'Jardins partagés dans l’oasis de Tozeur',
                'auteur' => 'nour', 'jure' => 'jury', 'photo' => 'maraichage',
                'montant' => 4500, 'duree' => 45, 'cree' => 9, 'approuve' => 6,
                'description' => "Nous remettons en culture trois parcelles abandonnées de l’oasis : nettoyage des seguias, semences et outils, puis répartition des jardins entre quinze familles.",
                'note' => 4, 'commentaire' => 'Projet collectif bien organisé, avec un vrai partage des parcelles.',
                'soutiens' => [
                    ['leila', 500, $don, 5, MethodePaiement::CARTE],
                    ['youssef', 300, $don, 2, MethodePaiement::E_DINAR],
                ],
            ],
        ];
    }

    private function user(string $cle): ?User
    {
        return $this->users->findOneBy(['email' => $cle.'@crowdfund.local']);
    }

    private function avis(Projet $projet, User $auteur, int $note, string $contenu, int $jours): void
    {
        $this->em->persist((new Review($projet, $auteur))->setNote($note)->setContenu($contenu)->setDateReview($this->ilYA($jours)));
    }

    private function ilYA(int $jours): \DateTimeImmutable
    {
        return new \DateTimeImmutable(sprintf('-%d days -%d minutes', $jours, random_int(5, 600)));
    }
}
