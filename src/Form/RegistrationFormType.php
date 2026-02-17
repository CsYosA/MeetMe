<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Regex;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'constraints' => [
                    new NotBlank([
                        'message' => 'Saisissez votre email.',
                    ]),
                    new Email([
                        'mode' => 'strict',
                        'message' => 'Saisir un email valide.',
                    ]),
                ],
            ])
            ->add('pseudo')
            ->add('identityDocument', FileType::class, [
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new NotNull([
                        'message' => 'Aucun document d\'identité founit(JPG ou PNG).',
                    ]),
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['image/jpeg', 'image/png'],
                        'mimeTypesMessage' => 'Le fichier doit être au format JPG ou PNG.',
                    ]),
                ],
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'attr' => [
                    'autocomplete' => 'new-password',
                    'minlength' => 8,
                    'pattern' => '(?=.*[a-z])(?=.*[A-Z])(?=.*[^A-Za-z0-9]).{8,}',
                    'title' => '8 caractères minimum, avec 1 majuscule, 1 minuscule et 1 caractère spécial.',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Saisissez un mot de passe valide',
                    ]),
                    new Length(
                        min: 8,
                        minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                        // max length allowed by Symfony for security reasons
                        max: 4096,
                    ),
                    new Regex(
                        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*[^\w\s]).+$/',
                        message: 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un caractère spécial.',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
        ]);
    }
}
