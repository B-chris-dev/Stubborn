<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class PriceFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add('range', ChoiceType::class, [
            'required' => false,
            'placeholder' => 'Fourchette de prix',
            'label' => false,
            'choices' => [
                '10 – 29 €' => '10-29',
                '30 – 35 €' => '30-35',
                '35 – 50 €' => '35-50',
            ],
        ]);
    }

    public function getBlockPrefix()
    {
        return ''; // supprime le préfixe pour que l'URL soit ?range=...
    }
}
