<?php

namespace App\Controller;


use App\Entity\SubscribeClient;
use App\Form\SubscribeClientType;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SubscribeController extends AbstractController
{
    /**
     * @Route("/subscribe", name="subscribe")
     */
    public function register(WSCMS $WSCMS, WSEspaceAffilie $affilie, Request $request): Response
    {
        $pays = array_column($WSCMS->Pays()['Pays'], 'id', 'name');
        $subscribeClient=new SubscribeClient();
        $form = $this->createForm(SubscribeClientType::class, $subscribeClient,['pays'=>$pays]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            dd($subscribeClient,$form->getData(),$_POST);
            $subscribe = $affilie->Subscribe($subscribeClient);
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
