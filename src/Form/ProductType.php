<?php

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Vich\UploaderBundle\Form\Type\VichFileType;


class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {

     
        $builder
            ->add('name', TextType::class, [
                'label' => false,
                'attr' => array('style' => 'width: 100px')
            ] )
            ->add('imageFile', VichFileType::class, [
                'label' => false,
                'required' => false,
                'allow_delete'  => false,
                'download_uri'  => false,
            ])
            ->add('price', NumberType::class, [
                'label' => false,
                'attr' => array('style' => 'width: 50px')
            ])
            ->add('top', ChoiceType::class, [
                'label' => false,
                'choices' => [
                   'non' => false, 
                   'oui' => true
                ],
                'attr' => array('style' => 'width: 50px')
            ])

            ->add('stockXS', NumberType::class, [
                'label' => false,
                 'data' => '2',
                'attr' => array('style' => 'width: 50px')
                
            ])
            ->add('stockS', NumberType::class, [
                'label' => false,
                 'data' => '2',
                'attr' => array('style' => 'width: 50px')
                
            ])
            ->add('stockM', NumberType::class, [
                'label' => false,
                 'data' => '2',
                'attr' => array('style' => 'width: 50px')
            ])
            ->add('stockL', NumberType::class, [
                'label' => false,
                 'data' => '2',
                'attr' => array('style' => 'width: 50px')
            ])
            ->add('stockXL', NumberType::class, [
                'label' => false,
                 'data' => '2',
                'attr' => array('style' => 'width: 50px')
            ]);
            
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
            
        ]);
    }
}