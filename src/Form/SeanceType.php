<?php

namespace App\Form;

use App\Entity\Seance;
use App\Entity\Film;
use App\Entity\Salle;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SeanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateDebut', DateTimeType::class, [
                'label' => 'Date & heure de début',
                'widget' => 'single_text',
            ])

            ->add('dateFin', DateTimeType::class, [
                'label' => 'Date & heure de fin',
                'widget' => 'single_text',
            ])

            // 🔹 FILM (par titre)
            ->add('film', EntityType::class, [
                'class' => Film::class,
                'choice_label' => 'titre',
                'label' => 'Film',
                'placeholder' => '— Choisir un film —',
            ])

            // 🔹 SALLE (avec capacité injectée)
            ->add('salle', EntityType::class, [
                'class' => Salle::class,
                'choice_label' => 'nom',
                'label' => 'Salle',
                'placeholder' => '— Choisir une salle —',

                // 👇 C’EST ICI LA PARTIE IMPORTANTE
                'choice_attr' => function (Salle $salle) {
                    return [
                        'data-capacite' => $salle->getCapacite(),
                    ];
                },
            ])

            // 🔹 NOMBRE DE PLACES (auto-rempli)
            ->add('nbrePlacesDisponible', IntegerType::class, [
                'label' => 'Nombre de places disponibles',
                'attr' => [
                    'readonly' => true, // 🔒 non modifiable
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Seance::class,
        ]);
    }
}
