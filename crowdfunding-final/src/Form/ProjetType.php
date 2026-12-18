<?php

namespace App\Form;

use App\Entity\Projet;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ProjetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre du projet',
                'attr' => ['placeholder' => 'Ex. Station solaire pour le lycée'],
                'empty_data' => '',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'help' => 'Expliquez le besoin, à qui le projet profite et comment l’argent sera utilisé.',
                'attr' => ['rows' => 8],
                'empty_data' => '',
            ])
            ->add('montant', NumberType::class, [
                'label' => 'Montant recherché (TND)',
                'scale' => 2,
                'html5' => true,
                'input' => 'string',
                'attr' => ['min' => 100, 'step' => 'any'],
            ])
            ->add('duree', IntegerType::class, [
                'label' => 'Durée de la collecte (jours)',
                'help' => 'Elle commence le jour de l’approbation par le jury.',
                'attr' => ['min' => 7, 'max' => 180],
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo du projet (facultative)',
                'mapped' => false,
                'required' => false,
                'help' => 'JPG, PNG ou WebP, 3 Mo maximum. Sans photo, une photo par défaut est utilisée.',
                'constraints' => [
                    new File(
                        maxSize: '3M',
                        extensions: ['jpg', 'jpeg', 'png', 'webp'],
                        extensionsMessage: 'Envoyez une image JPG, PNG ou WebP.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Projet::class]);
    }
}
