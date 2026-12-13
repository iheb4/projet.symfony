<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/** Décision du jury sur un projet en attente. */
class EvaluationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('note', ChoiceType::class, [
                'label' => 'Note du projet',
                'choices' => ['5 sur 5' => 5, '4 sur 5' => 4, '3 sur 5' => 3, '2 sur 5' => 2, '1 sur 5' => 1],
                'placeholder' => 'Choisir une note',
                'constraints' => [new NotBlank(message: 'Donnez une note au projet.')],
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire du jury',
                'help' => 'Il est visible par l’équipe. En cas de refus, expliquez ce qu’il faut corriger.',
                'attr' => ['rows' => 5],
                'constraints' => [
                    new NotBlank(message: 'Justifiez la décision en quelques mots.'),
                    new Length(min: 10, max: 2000, minMessage: 'Le commentaire doit contenir au moins {{ limit }} caractères.'),
                ],
            ])
            ->add('approuver', SubmitType::class, ['label' => 'Approuver le projet', 'attr' => ['class' => 'btn btn-success']])
            ->add('refuser', SubmitType::class, ['label' => 'Refuser le projet', 'attr' => ['class' => 'btn btn-danger-outline']]);
    }
}
