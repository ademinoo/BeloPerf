<?php

namespace App\Form;

use App\Entity\Contact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('lastName', TextType::class, [
                'label' => 'Nom', 'empty_data' => '',
                'attr' => ['maxlength' => 255, 'autocomplete' => 'family-name'],
            ])
            ->add('firstName', TextType::class, [
                'label' => 'Prénom', 'empty_data' => '',
                'attr' => ['maxlength' => 255, 'autocomplete' => 'given-name'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail', 'required' => false,
                'attr' => ['maxlength' => 255, 'autocomplete' => 'email'],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Téléphone', 'required' => false,
                'attr' => ['maxlength' => 10, 'inputmode' => 'numeric', 'autocomplete' => 'tel'],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message', 'empty_data' => '',
                'help' => 'Précise le modèle, l’année et la motorisation pour une demande de compatibilité.',
                'attr' => ['maxlength' => 1000, 'rows' => 5],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }
}
