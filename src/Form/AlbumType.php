<?php

namespace App\Form;

use App\Entity\Album;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Classe représentant le formulaire pour l'entité Album.
 * Cette classe est utilisée pour créer et gérer les formulaires liés aux albums.
 *
 * @extends AbstractType<Album>
 */
class AlbumType extends AbstractType
{
    /**
     * Construit le formulaire pour l'entité Album.
     *
     * @param FormBuilderInterface<Album|null> $builder L'objet FormBuilder pour construire le formulaire
     * @param array<string, mixed>             $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Ajoute un champ de texte pour le nom de l'album avec une étiquette personnalisée
        $builder->add('name', TextType::class, [
            'label' => 'Nom',
        ]);
    }

    /**
     * Configure les options par défaut pour le formulaire.
     *
     * @param OptionsResolver $resolver L'objet OptionsResolver pour configurer les options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        // Définit la classe de données associée au formulaire comme étant l'entité Album
        $resolver->setDefaults([
            'data_class' => Album::class,
            'translation_domain' => false,
        ]);
    }
}
