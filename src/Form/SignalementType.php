<?php

namespace App\Form;

use App\Entity\Signalement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class SignalementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motif', ChoiceType::class, [
                'label' => 'Raison du signalement (Obligatoire)',
                'placeholder' => 'Choisir une raison',
                'choices' => [
                    'Contenu inapproprie' => 'contenu_inapproprie',
                    'Harcelement' => 'harcelement',
                    'Spam' => 'spam',
                    'Usurpation d\'identite' => 'usurpation_identite',
                    'Autre' => 'autre',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez selectionner une raison.',
                    ]),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Commentaire  (Optionnel)',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Donnez plus de détails sur votre signalement...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Signalement::class,
        ]);
    }
}
