<?php

namespace App\Form;

use App\Entity\Equipe;
use App\Entity\TypeEquipe;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EquipeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('nom', TextType::class, ['label' => 'Nom de l’équipe', 'empty_data' => '']);

        if ($options['choisir_type']) {
            $builder->add('typeEquipe', EntityType::class, [
                'class' => TypeEquipe::class,
                'label' => 'Type d’équipe',
                'choice_label' => 'libelle',
                'placeholder' => 'Choisir un type',
                'help' => 'Le type donne le rôle des membres. Il ne change plus après la création.',
            ]);
        }

        $builder->add('description', TextareaType::class, ['label' => 'Description', 'required' => false, 'attr' => ['rows' => 3]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Equipe::class, 'choisir_type' => false]);
    }
}
