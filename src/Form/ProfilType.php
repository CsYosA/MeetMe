<?php

namespace App\Form;

use App\Entity\CentreInteret;
use App\Entity\Profil;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\All;

class ProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dateMax = new \DateTime('-18 years');

        $builder
        
       ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text', 
                'attr' => [
                    'class' => 'form-control',
                    // On dit au calendrier : "On ne peut pas aller plus loin que 2008"
                    'max' => $dateMax->format('Y-m-d') 
                ],
                'constraints' => [
                    new LessThanOrEqual([
                        // On vérifie côté serveur que la date est bien inférieure ou égale à il y a 18 ans
                        'value' => 'today - 18 years',
                        'message' => 'Vous devez avoir au moins 18 ans pour vous inscrire.'
                    ])
                ]
            ])

            // Le genre avec des choix prédéfinis
            ->add('genre', ChoiceType::class, [
                'label' => 'Genre',
                'choices' => [
                    'Homme' => 'Homme',
                    'Femme' => 'Femme',
                    'Autre' => 'Autre',
                ],
                'attr' => ['class' => 'form-select']
            ])
            // La ville de résidence
           ->add('ville', TextType::class, [
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'id' => 'ville-input', // Requis pour le Javascript
                    'list' => 'villes-list', // Relie à la liste de suggestions
                    'autocomplete' => 'off',
                    'placeholder' => 'Commencez à taper...'
                ]
            ])
            // Pensez à corriger la faute de frappe dans l'entité si possible (quartier).
           ->add('quartier', TextType::class, [
                'required' => false,
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new Regex(
                        pattern: "/^[a-zA-Z0-9\s\-éèàçùîï]+$/",
                        message: "Le quartier ne peut contenir que des lettres et des chiffres (pas de @, #, etc.)."
                    ),
                ],
            ])

            ->add('bio', TextareaType::class, [
                'label' => 'Votre bio',
                'required' => false,
                'attr' => ['class' => 'form-control', 'rows' => 4]
            ])
            // Ici on gère la relation ManyToMany avec les Centres d'Intérêt
            ->add('centreInterets', EntityType::class, [
                'class' => CentreInteret::class,
                'choice_label' => 'libelle', // Ce qui s'affiche (ex: "Sport", "Musique")
                'multiple' => true,          // On peut en choisir plusieurs
                'expanded' => true,          // Affiche des Checkbox au lieu d'une liste
                'label' => 'Vos centres d\'intérêt',
                'attr' => ['class' => 'd-flex flex-wrap gap-3']
            ])

            ->add('photoDeProfilFile', FileType::class, [
                'label' => 'Ma photo de profil principale',
                'mapped' => false, 
                'required' => false,
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new Image([
                        'maxSize' => '5M',
                        'mimeTypes' => ['image/jpeg', 'image/png'],
                        'mimeTypesMessage' => 'Veuillez uploader une image JPG ou PNG valide.',
                    ])
                ],
    ])

            ->add('galerieFiles', FileType::class, [
                'label' => 'Ajouter des photos à ma galerie',
                'mapped' => false, 
                'required' => false,
                'multiple' => true, 
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new All([ 
                        'constraints' => [
                            new Image([
                                'maxSize' => '5M',
                                'mimeTypes' => ['image/jpeg', 'image/png'],
                            ])
                        ],
                    ]),
                ],
            ]);
            
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Profil::class,
        ]);
    }
}
