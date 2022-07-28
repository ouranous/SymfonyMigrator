<?php

namespace App\Form;

use App\Entity\SubscribeClient;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SubscribeClientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('file', FileType::class, array('required' => false))
            ->add('nomprenom')
            ->add('nomagence')
            ->add('adresse')
            ->add('categorie', ChoiceType::class, array(
                'choices' => array(
                    'A' => 'A',
                    'B' => 'B'
                ),
                'required' => true
            ))
            ->add('email')
            ->add('tel')
            ->add('fax')
            ->add('tel2')
            ->add('registre')
            ->add('emailAgence')
            ->add('ville')
            ->add('pays', ChoiceType::class, [
                'choices' => $options['pays'],
                'data' => 219
            ])
            ->add('matriculeFiscale')
            ->add('localite')
            ->add('codePostal')
            ->add('licence')
            ->add('iata')
            ->add('login', TextType::class)
            ->add('password', PasswordType::class, [
                'attr' => [
                    'autocomplete' => 'off'
                ]
            ])
            ->add('confirmpass', PasswordType::class)
            ->add('type', ChoiceType::class, array(
                'required' => true,
                'choices' => array(
                    6 => "Agence B2B",
                    1 => "Association",
                    2 => "Amicale",
                    3 => "Établissement public",
                    4 => "Fondation",
                    5 => "Société"
                )
            ))
            ->add('langue', ChoiceType::class, array(
                'required' => true,
                'choices' => array(
                    'Français' => "Français",
                    'English' => "English",
                    'Espagnole' => "Espagnole",
                )
            ))
            ->add('devise', ChoiceType::class, array(
                'required' => true,
                'choices' => array(
                    'Dinars Tunisien' => "Dinars Tunisien",
                    'Baht thaïlandais' => "Baht thaïlandais",
                    'Dinars Algérien' => "Dinars Algérien",
                    'Dollars' => "Dollars",
                    'EURO' => "EURO",
                    'GBP' => "GBP",
                    'PDS' => "PDS"
                )
            ))
            ->add('message', TextareaType::class, array(
                'required' => false
            ))
            ->add('pattente')
            ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            "data_class" => SubscribeClient::class,
            "method"=>"post",
            "csrf_protection"=>false
        ]);
    }

    public function getBlockPrefix()
    {
        return "filtre";
    }

}
