<?php
namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SearchProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ageMin', IntegerType::class, ['required' => false, 'label' => 'Âge minimum'])
            ->add('ageMax', IntegerType::class, ['required' => false, 'label' => 'Âge maximum'])
            ->add('genres', ChoiceType::class, [
                'choices' => ['Homme' => 'Homme', 'Femme' => 'Femme', 'Autre' => 'Autre'],
                'expanded' => true, 
                'multiple' => true,
                'required' => false
            ])
            ->add('distanceMax', \Symfony\Component\Form\Extension\Core\Type\RangeType::class, [
                'required' => false,
                'label' => 'Distance max (km)',
                'attr' => [
                    'min' => 0,
                    'max' => 100,
                    'step' => 5,
                    'value' => 50, 
                    'class' => 'form-range' 
    ]
])
            ->add('centresInteret', ChoiceType::class, [
                'choices' => [
                    'Sport' => 'sport',
                    'Musique' => 'musique',
                    'Voyage' => 'voyage',
                    'Cuisine' => 'cuisine'
                ],
                'expanded' => true,
                'multiple' => true,
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['method' => 'GET', 'csrf_protection' => false]);
    }
}