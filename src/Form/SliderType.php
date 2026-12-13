<?php

namespace App\Form;

use App\Entity\Slider;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SliderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'empty_data' => '',
                'attr' => ['maxlength' => 255],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu',
                'empty_data' => '',
                'attr' => ['maxlength' => 255, 'rows' => 4],
            ])
            ->add('buttonText', TextType::class, [
                'label' => 'Texte du bouton',
                'required' => false,
                'attr' => ['maxlength' => 30],
            ])
            ->add('buttonLink', TextType::class, [
                'label' => 'Lien du bouton',
                'required' => false,
                'help' => 'Un chemin du site, par exemple /boutique, ou une adresse HTTP ou HTTPS.',
                'attr' => ['maxlength' => 255],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Slider::class,
        ]);
    }
}
