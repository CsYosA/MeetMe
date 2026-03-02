<?php

namespace App\Form;

use App\Entity\PrefVisibilite;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

class PrefVisibiliteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $choixGenre = [
            'Tous'  => 'Tous',
            'Homme' => 'Homme',
            'Femme' => 'Femme',

        ];


        $builder
            ->add('ageMinVisible', IntegerType::class, [
                'label'    => 'Âge minimum',
                'required' => false,
                'attr'     => ['class' => 'form-control', 'min' => 18, 'max' => 99],
                'constraints' => [
                    new Range([
                        'min' => 18,
                        'max' => 99,
                        'notInRangeMessage' => "L'âge doit être entre {{ min }} et {{ max }} ans.",
                    ]),
                ],

            ])
            ->add('ageMaxVisible', IntegerType::class, [
                'label'    => 'Âge maximum',
                'required' => false,
                'attr'     => ['class' => 'form-control', 'min' => 18, 'max' => 99],
                'constraints' => [
                    new Range([
                        'min' => 18,
                        'max' => 99,
                        'notInRangeMessage' => "L'âge doit être entre {{ min }} et {{ max }} ans.",
                    ]),
                ],

            ])
            ->add('genreVisible', ChoiceType::class, [
                'label'    => 'Genre autorisé à voir mon profil',
                'choices'  => $choixGenre,
                'required' => false,
                'attr'     => ['class' => 'form-select'],
            ])
            ->add('ageMinRecherche', IntegerType::class, [
                'label'    => 'Âge minimum',
                'required' => false,
                'attr'     => ['class' => 'form-control', 'min' => 18, 'max' => 99],
                'constraints' => [
                    new Range([
                        'min' => 18,
                        'max' => 99,
                        'notInRangeMessage' => "L'âge doit être entre {{ min }} et {{ max }} ans.",
                    ]),
                ],
            ])
            ->add('ageMaxRecherche', IntegerType::class, [
                'label'    => 'Âge maximum',
                'required' => false,
                'attr'     => ['class' => 'form-control', 'min' => 18, 'max' => 99],
                'constraints' => [
                    new Range([
                        'min' => 18,
                        'max' => 99,
                        'notInRangeMessage' => "L'âge doit être entre {{ min }} et {{ max }} ans.",
                    ]),
                ],
            ])
            ->add('genreRecherche', ChoiceType::class, [
                'label'    => 'Genre recherché',
                'choices'  => $choixGenre,
                'required' => false,
                'attr'     => ['class' => 'form-select'],
            ])
            ->add('distanceMax', IntegerType::class, [
                'label'    => 'Distance maximum (en km)',
                'required' => false,
                'attr'     => ['class' => 'form-control', 'min' => 1, 'max' => 500],
                'constraints' => [
                    new Range([
                        'min' => 1,
                        'max' => 500,
                        'notInRangeMessage' => 'La distance doit être entre {{ min }} et {{ max }} km.',
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PrefVisibilite::class,
        ]);

    }


}
