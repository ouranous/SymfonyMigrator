<?php

namespace App\Controller\EspaceAffilie;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/subscribe")
 */
class SubscribeController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/", name="subscribe")
     */
    public function subscribe(WSCMS $WSCMS, WSEspaceAffilie $affilie, Request $request): Response
    {
        $pays = array_column($WSCMS->Pays()['Pays'], 'id', 'name');
        $_pays = array_column($WSCMS->Pays()['Pays'], 'id', 'code');
        $agence=$WSCMS->Agence()['Agence'];
        
        $form = $this->createFormBuilder()
            ->add('file', FileType::class, array('required' => false))
            ->add('nomprenom')
            ->add('nomagence')
            ->add('adresse',TextType::class,[
                'required'=>false
            ])
            ->add('categorie', ChoiceType::class, array(
                'choices' => array(
                    'A' => 'A',
                    'B' => 'B'
                ),
                'required' => true
            ))
            ->add('email',EmailType::class)
            ->add('tel')
            ->add('fax')
            ->add('tel2',TextType::class,[
                'required'=>false
            ])
            ->add('registre',TextType::class,[
                'required'=>false
            ])
            ->add('emailAgence',TextType::class,[
                'required'=>false
            ])
            ->add('ville')
            ->add('pays', ChoiceType::class, [
                'choices' => $pays,
                'required'=>true,
                'data' => $_pays[$agence['nationalite']]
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
            ->add('pattente',TextType::class,[
                'required'=>false
            ])
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data=$form->getData();

            if($data['file'])
                $data['file']=json_encode([
                    'base64'=> base64_encode(file_get_contents($data['file']->getPathName())),
                    'originalName'=>$data['file']->getClientOriginalName(),
                    'size'=>$data['file']->getSize(),
                    'mimeType'=>$data['file']->getMimeType()
                ]);


            $country=strtoupper(array_search($data['pays'],$pays));
            if(isset($_SERVER["DOMAINE_BACK_$country"]))
                $this->get('session')->set('DOMAINE_BACK',"DOMAINE_BACK_$country");
            $subscribe = $affilie->Subscribe($data);

            if (isset($subscribe['Erreur']))
                $this->addFlash('danger', $subscribe['Erreur']);
            elseif (isset($subscribe['Error']))
                $this->addFlash('danger', $subscribe['Error']);
            elseif (isset($subscribe['succes']) && $subscribe['succes'] == 'ok'){
                $this->addFlash('success', "Votre Inscription a été  effectuée avec succés");
                return $this->redirectToRoute('sucess_subscribe');
            }
        }

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Subscribe/subscribe.html.twig'), [
            'form' => $form->createView()
        ]);
    }

    /**
     * @Route("/sucess", name="sucess_subscribe")
     */
    public function showSuccesAction()
    {
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Subscribe/sucess_subscribe.html.twig'));
    }
}
