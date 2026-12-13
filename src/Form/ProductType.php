<?php

namespace App\Form;

use App\Entity\Brand;
use App\Entity\Category;
use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Intl\Countries;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Les produits enregistrés utilisent les noms français des pays.
        $pays = Countries::getNames('fr');

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du produit',
                'empty_data' => '',
                'attr' => ['maxlength' => 255],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'empty_data' => '',
                'attr' => ['maxlength' => 1000],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix',
                'currency' => 'EUR',
                'divisor' => 100,
                'input' => 'integer',
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
            ])
            ->add('note', IntegerType::class, [
                'label' => 'Note sur 20',
                'attr' => ['min' => 0, 'max' => 20],
            ])
            ->add('family', ChoiceType::class, [
                'label' => 'Famille',
                'placeholder' => 'Choisir une famille',
                'choices' => [
                    'Moteur' => 'Moteur',
                    'Électronique' => 'Électronique',
                    'Châssis' => 'Châssis',
                ],
                'invalid_message' => 'Choisis une famille de la liste.',
            ])
            ->add('brand', EntityType::class, [
                'class' => Brand::class,
                'choice_label' => 'name',
                'label' => 'Marque',
                'placeholder' => 'Choisir une marque',
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une catégorie',
            ])
            ->add('country', CountryType::class, [
                'label' => 'Pays',
                'placeholder' => 'Choisir un pays',
                'choice_loader' => null,
                'choices' => array_combine($pays, $pays),
                'invalid_message' => 'Choisis un pays de la liste.',
            ])
            ->add('bestSeller', CheckboxType::class, [
                'label' => 'Best Seller',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
