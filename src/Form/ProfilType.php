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

class ProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        //age avec validation pour être sûr que l'utilisateur a au moins 18 ans
            ->add('age', IntegerType::class, [
                'label' => 'Votre âge',
                'attr' => ['class' => 'form-control', 'min' => 18]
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
                'label' => 'Ville',
                'attr' => [
                    'class' => 'form-control',
                    'pattern' => "[A-Za-zÀ-ÖØ-öø-ÿ'’\\-\\s]+",
                    'title' => 'La ville ne peut contenir que des lettres.',
                ],
                'constraints' => [
                    new Regex(
                        pattern: "/^[\\p{L}][\\p{L}\\s'’-]*$/u",
                        message: 'La ville ne peut contenir que des lettres.',
                    ),
                ],
            ])
            // Pensez à corriger la faute de frappe dans l'entité si possible (quartier).
            ->add('quartier', TextType::class, [
                'label' => 'Quartier',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'pattern' => "[0-9A-Za-zÀ-ÖØ-öø-ÿ'’\\-\\s]+",
                    'title' => 'Le quartier ne peut contenir que des lettres et des chiffres.',
                ],
                'constraints' => [
                    new Regex(
                        pattern: "/^(|[\\p{L}\\d][\\p{L}\\d\\s'’-]*)$/u",
                        message: 'Le quartier ne peut contenir que des lettres et des chiffres.',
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
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Profil::class,
        ]);
    }
}
