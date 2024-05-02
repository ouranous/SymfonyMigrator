<?php


namespace App\Controller\Chat;


use App\Service\Generale;
use App\Service\WSChat;
use App\Twig\Extension\GeneraleExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;

class IndexController extends AbstractController
{
    /**
     * @var Generale
     */
    private $service;

    public function __construct(Generale $service, WSChat $WSChat)
    {
        $this->service = $service;
        $this->WSChat = $WSChat;
    }

    /**
     * @Route("/chat", name="chat")
     */
    public function chat( Session $session, WSChat $WSChat, Request $request): Response
    {

        if (!$this->service->hasModule('chat')) {
            $this->addFlash('danger', 'Produit sans licence');
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        }

        return $this->render($this->service->checkCustomTemplate('Chat/chat.html.twig'), []);

    }


    /**
     * @Route("/ajout-discussion", name="ajout_discussion")
     */
    public function ajoutDiscussion(WSChat $WSChat, Session $session, Request $request, GeneraleExtension $generaleExtension): Response
    {
        if (!is_null($this->get('session')->get('client')['amicale']['personnelles']))
            foreach ($this->get('session')->get('client')['amicale']['personnelles'] as $usr) {
                $tabUser[$usr['nomPrenom']] = $usr['user']['id'];
            }

        $form = $this->createFormBuilder()
            ->add('titre', TextType::class)
            ->getForm();


        if ($request->isMethod('POST')) {

            $form->handleRequest($request);

            if ($form->isSubmitted()) {

                $data = $form->getData();

                /*dd($data);*/

                $params = array(
                    'titre' => $data['titre'],
                    'etat' => 1,

                );

                $result = $WSChat->addDiscussion($params);

                /*dd($result);*/

                if ($result) {
                    $msg = "<span style='color:green'> discussion ajoute avec succès !</span>";
                    $this->addFlash('success', $msg);
                } else {
                    $msg = '<span style="color:red">Echèc d\'ajout</span>';
                    $this->addFlash('danger', $msg);
                }

                return $this->redirectToRoute('chat');


            }


        }

        return $this->render($this->service->checkCustomTemplate('Chat/chat.html.twig'), array(
            'form' => $form->createView(),
        ));
    }

    /**
     * @Route("/ajout-ligne", name="ajout_ligne")
     */
    public function ajoutLigne(WSChat $WSChat, Session $session, Request $request, GeneraleExtension $generaleExtension): Response
    {
        if (!is_null($this->get('session')->get('client')['amicale']['personnelles']))
            foreach ($this->get('session')->get('client')['amicale']['personnelles'] as $usr) {
                $tabUser[$usr['nomPrenom']] = $usr['user']['id'];
            }

        $form = $this->createFormBuilder()
            ->add('message', TextType::class)
            ->getForm();


        if ($request->isMethod('POST')) {

            $form->handleRequest($request);

            if ($form->isSubmitted()) {

                $data = $form->getData();

                /*dd($data);*/

                $params = array(
                    'titre' => $data['message'],
                    'entete' => $data['entete'],

                );

                $result = $WSChat->addLigne($params);

                /*dd($result);*/

                if ($result) {
                    $msg = "<span style='color:green'> ligne ajoute avec succès !</span>";
                    $this->addFlash('success', $msg);
                } else {
                    $msg = '<span style="color:red">Echèc d\'ajout</span>';
                    $this->addFlash('danger', $msg);
                }

                return $this->redirectToRoute('chat');


            }


        }

        return $this->render($this->service->checkCustomTemplate('Chat/chat.html.twig'), array(
            'form' => $form->createView(),
        ));
    }
}