<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Form\InscriptionType;
use App\Repository\EquipeRepository;
use App\Repository\TypeEquipeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
        EquipeRepository $equipes,
        TypeEquipeRepository $types,
        Security $security,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $user = new User();
        $form = $this->createForm(InscriptionType::class, $user, [
            'profil_initial' => InscriptionType::DEVELOPPEUR === $request->query->get('profil')
                ? InscriptionType::DEVELOPPEUR
                : InscriptionType::DONNEUR,
        ]);
        $form->handleRequest($request);

        $equipe = null;
        if ($form->isSubmitted() && InscriptionType::DEVELOPPEUR === $form->get('profil')->getData()) {
            $existante = $form->get('equipeExistante')->getData();
            $nouveauNom = trim((string) $form->get('nouvelleEquipe')->getData());

            if (null !== $existante && '' !== $nouveauNom) {
                $form->get('nouvelleEquipe')->addError(new FormError('Choisissez une équipe existante ou créez-en une, pas les deux.'));
            } elseif (null !== $existante) {
                $equipe = $existante;
            } elseif ('' === $nouveauNom) {
                $form->get('nouvelleEquipe')->addError(new FormError('Choisissez une équipe ou donnez un nom à la vôtre.'));
            } elseif (null !== $equipes->findOneBy(['nom' => $nouveauNom])) {
                $form->get('nouvelleEquipe')->addError(new FormError('Une équipe porte déjà ce nom.'));
            } else {
                $equipe = (new Equipe())->setNom($nouveauNom)->setTypeEquipe($types->obtenir(TypeEquipe::DEV));
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $equipe ??= $equipes->communauteDonneurs();
            $equipe->addMembre($user);
            $user->setPassword($hasher->hashPassword($user, $form->get('motDePasse')->getData()));
            $em->persist($equipe);
            $em->persist($user);
            $em->flush();

            $security->login($user, 'form_login', 'main');
            $this->addFlash('success', 'Bienvenue '.$user->getPrenom().', votre compte est créé.');

            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('registration/register.html.twig', ['form' => $form]);
    }
}
