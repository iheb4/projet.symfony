<?php

namespace App\Form;

use App\Enum\MethodePaiement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotNull;

/** Paiement simulé : on choisit seulement un moyen, sans numéro de carte. */
class PaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('methode', EnumType::class, [
            'class' => MethodePaiement::class,
            'label' => 'Moyen de paiement',
            'choice_label' => static fn (MethodePaiement $m): string => $m->label(),
            'expanded' => true,
            'data' => MethodePaiement::CARTE,
            'constraints' => [new NotNull(message: 'Choisissez un moyen de paiement.')],
        ]);
    }
}
