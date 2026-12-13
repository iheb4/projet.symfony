<?php

namespace App\Form;

use App\Entity\Equipe;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Repository\EquipeRepository;
use App\Security\PolitiqueMotDePasse;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Inscription : la personne choisit son profil. Un donneur rejoint la
 * communauté des donneurs ; un développeur rejoint une équipe ou en crée une.
 */
class InscriptionType extends AbstractType
{
    public const DONNEUR = 'donneur';
    public const DEVELOPPEUR = 'developpeur';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('profil', ChoiceType::class, [
                'label' => 'Je veux',
                'mapped' => false,
                'choices' => [
                    'Soutenir des projets' => self::DONNEUR,
                    'Proposer un projet avec mon équipe' => self::DEVELOPPEUR,
                ],
                'expanded' => true,
                'data' => $options['profil_initial'],
            ])
            ->add('equipeExistante', EntityType::class, [
                'class' => Equipe::class,
                'mapped' => false,
                'required' => false,
                'label' => 'Rejoindre une équipe existante',
                'placeholder' => 'Aucune, je crée une équipe',
                'query_builder' => static fn (EquipeRepository $r) => $r->requeteParType(TypeEquipe::DEV),
            ])
            ->add('nouvelleEquipe', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Ou créer une équipe',
                'attr' => ['placeholder' => 'Nom de la nouvelle équipe', 'maxlength' => 100],
            ])
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'empty_data' => ''])
            ->add('nom', TextType::class, ['label' => 'Nom', 'empty_data' => ''])
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail', 'empty_data' => ''])
            ->add('motDePasse', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'first_options' => ['label' => 'Mot de passe', 'help' => PolitiqueMotDePasse::AIDE, 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'Confirmer le mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'invalid_message' => 'Les deux mots de passe sont différents.',
                'constraints' => PolitiqueMotDePasse::contraintes(),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'profil_initial' => self::DONNEUR,
        ]);
    }
}
