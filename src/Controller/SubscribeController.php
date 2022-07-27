<?php

namespace App\Controller;

use App\Security\EmailVerifier;
use App\Service\Generale;
use App\Service\WSAuth;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use Back\AdministrationBundle\Entity\SubscribeClient;
use Back\TaskNotificationBundle\Entity\Notification;
use Back\UserBundle\Entity\User;
use ContainerDElE3Hy\getConsole_ErrorListenerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class SubscribeController extends AbstractController
{
    /**
     * @Route("/subscribe", name="subscribe")
     */
    public function register(WSCMS $WSCMS, WSEspaceAffilie $affilie, Request $request): Response
    {
        $pays = $WSCMS->Pays()['Pays'];
        $pays = array_column($pays, 'id', 'name');
        $form = $this->createFormBuilder()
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
                'choices' => $pays,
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
            ->getForm();
        if ($request->isMethod('POST')) {
            $subscribe = $affilie->Subscribe($_POST['form']);
            if (isset($subscribe['Erreur']))
                $this->addFlash('danger', $subscribe['Erreur']);
            elseif (isset($subscribe['succes']) && $subscribe['succes'] == 'ok')
                return $this->redirectToRoute('sucess_subscribe');
        }
        return $this->render('FrontCommun/subscribe/subscribe.html.twig', [
            'form' => $form->createView()
        ]);
    }

    /**
     * @Route("/sucess-subscribe", name="sucess_subscribe")
     */
    public function ConfirmEmailAction($SubscribeClient)
    {

        $em = $this->getDoctrine()->getManager();
        $SubscribeClient = $em->getRepository(SubscribeClient::class)->findBy(array('message' => $SubscribeClient));
        $message = 'Confirmation du mail d\'inscription par L\'agence ' . $SubscribeClient[0]->getNomagence();
        $users = $em->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            if ($user->isEnabled()) {
                $notif = new Notification($user, 4, $message, null, $user);
                $em->persist($notif);
            }

        }
        $em->flush();
        $this->addFlash('success', "Confirmation email a été  effectuée avec succés");
        return $this->render(':FrontCommun/EspaceAffilie:confirm_email.html.twig', array());
    }

    /**
     * @Route("/sucess-subscribe", name="sucess_subscribe")
     */
    public function showSuccesAction()
    {
        return $this->render(':FrontCommun/EspaceAffilie:sucess_subscribe.html.twig', array());
    }
}
