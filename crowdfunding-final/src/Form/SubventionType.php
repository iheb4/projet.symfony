<?php

namespace App\Form;

use App\Enum\TypeSubvention;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Positive;

/** Formulaire « Subventionner » : choix du type puis du montant. */
class SubventionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('typeSubvention', EnumType::class, [
                'class' => TypeSubvention::class,
                'label' => 'Comment voulez-vous aider ?',
                'choice_label' => static fn (TypeSubvention $t): string => $t->label(),
                'expanded' => true,
                'data' => TypeSubvention::GRATUIT,
                'constraints' => [new NotNull(message: 'Choisissez don gratuit ou crédit.')],
            ])
            ->add('montant', NumberType::class, [
                'label' => 'Montant (TND)',
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 1, 'step' => 'any', 'placeholder' => '100'],
                'constraints' => [
                    new NotBlank(message: 'Indiquez un montant.'),
                    new Positive(message: 'Le montant doit être positif.'),
                ],
            ]);
    }
}
