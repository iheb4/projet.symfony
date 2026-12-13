<?php

namespace App\Form;

use App\Entity\User;
use App\Security\PolitiqueMotDePasse;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MotDePasseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('actuel', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [new UserPassword(message: 'Le mot de passe actuel est incorrect.')],
            ])
            ->add('nouveau', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Nouveau mot de passe', 'help' => PolitiqueMotDePasse::AIDE, 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'Confirmer', 'attr' => ['autocomplete' => 'new-password']],
                'invalid_message' => 'Les deux mots de passe sont différents.',
                'constraints' => PolitiqueMotDePasse::contraintes($options['utilisateur']),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['utilisateur' => null]);
        $resolver->setAllowedTypes('utilisateur', ['null', User::class]);
    }
}
