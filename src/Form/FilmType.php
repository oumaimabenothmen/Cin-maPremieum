<?php

namespace App\Form;

use App\Entity\Film;
use App\Entity\Acteur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FilmType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class)
            ->add('description', TextareaType::class)
            ->add('genre', TextType::class)
            ->add('duree', IntegerType::class)
            ->add('acteurs', EntityType::class, [
                'class' => Acteur::class,
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => false,
            ])
            // ✅ CHAMP UPLOAD IMAGE
           ->add('photoFile', FileType::class, [
        'label' => 'Affiche du film',
        'mapped' => false,
        'required' => false,
    ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Film::class,
        ]);
    }
}
