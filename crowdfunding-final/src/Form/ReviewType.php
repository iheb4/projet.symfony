<?php

namespace App\Form;

use App\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('note', ChoiceType::class, [
                'label' => 'Votre note',
                'choices' => ['5 sur 5' => 5, '4 sur 5' => 4, '3 sur 5' => 3, '2 sur 5' => 2, '1 sur 5' => 1],
                'placeholder' => 'Choisir une note',
            ])
            ->add('contenu', TextareaType::class, [
                'label' => 'Votre avis',
                'attr' => ['rows' => 4, 'maxlength' => 2000],
                'empty_data' => '',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Review::class, 'empty_data' => null]);
    }
}
