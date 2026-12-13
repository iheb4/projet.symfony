<?php

namespace App\Form;

use App\Entity\Message;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $expediteur */
        $expediteur = $options['expediteur'];

        $builder
            ->add('destinataire', EntityType::class, [
                'class' => User::class,
                'label' => 'Destinataire',
                'placeholder' => 'Choisir une personne',
                'choice_label' => static fn (User $u): string => $u->getNomComplet(),
                'group_by' => static fn (User $u): string => (string) $u->getEquipe()?->getNom(),
                'query_builder' => static fn (UserRepository $r) => $r->createQueryBuilder('u')
                    ->join('u.equipe', 'e')->addSelect('e')
                    ->andWhere('u != :moi')
                    ->setParameter('moi', $expediteur)
                    ->orderBy('e.nom', 'ASC')
                    ->addOrderBy('u.prenom', 'ASC'),
            ])
            ->add('sujet', TextType::class, ['label' => 'Objet', 'empty_data' => ''])
            ->add('contenu', TextareaType::class, ['label' => 'Message', 'attr' => ['rows' => 7], 'empty_data' => '']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Message::class, 'empty_data' => null]);
        $resolver->setRequired('expediteur');
        $resolver->setAllowedTypes('expediteur', User::class);
    }
}
