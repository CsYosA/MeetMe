<?php

namespace App\Form;

use App\Entity\CentreInteret; 
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\RangeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

class SearchProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ageMin', IntegerType::class, [
                'required' => false,
                'label' => 'Âge minimum',
                'attr' => ['min' => 18],
                'constraints' => [
                    new Range([
                        'min' => 18,
                        'notInRangeMessage' => "L'âge minimum doit être supérieur ou égal à {{ min }} ans.",
                    ]),
                ],
            ])
            ->add('ageMax', IntegerType::class, [
                'required' => false,
                'label' => 'Âge maximum',
                'attr' => ['min' => 18],
                'constraints' => [
                    new Range([
                        'min' => 18,
                        'notInRangeMessage' => "L'âge maximum doit être supérieur ou égal à {{ min }} ans.",
                    ]),
                ],
            ])
            ->add('genres', ChoiceType::class, [
                'choices' => ['Homme' => 'Homme', 'Femme' => 'Femme', 'Autre' => 'Autre'],
                'expanded' => true, 
                'multiple' => true,
                'required' => false
            ])
            ->add('distanceMax', RangeType::class, [
                'required' => false,
                'label' => 'Distance max (km)',
                'data' => 50,
                'attr' => [
                    'min' => 0,
                    'max' => 1000,
                    'step' => 10,
                    'class' => 'form-range' 
                ]
            ])
            ->add('centresInteret', EntityType::class, [
                'class' => CentreInteret::class,
                'choice_label' => 'libelle', 
                'expanded' => true,
                'multiple' => true,
                'required' => false,
                'label' => 'Centres d\'intérêt'
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET', 
            'csrf_protection' => false
        ]);
    }
}