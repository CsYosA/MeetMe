<?php

namespace App\Form;

use App\Entity\PrefNotification;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PrefNotificationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('emailActive', CheckboxType::class, [
                'label' => 'Recevoir des alertes par e-mail',
                'required' => false, // On met "false" pour que l'utilisateur ait le droit de décocher
                'attr' => ['class' => 'form-check-input', 'role' => 'switch']
            ])
            ->add('pushActive', CheckboxType::class, [
                'label' => 'Recevoir des notifications Push sur l\'appareil',
                'required' => false,
                'attr' => ['class' => 'form-check-input', 'role' => 'switch']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PrefNotification::class,
        ]);
    }
}