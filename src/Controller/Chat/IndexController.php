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

        $formDiscussion = $this->createFormBuilder()
            ->add('titre', TextType::class)
            ->getForm();

        $formLigne = $this->createFormBuilder()
            ->add('message', TextType::class)
            ->getForm();




        if ($request->isMethod('POST')) {

            if ($_POST['add'] == "Discussion"){
                $formDiscussion->handleRequest($request);
                if ($formDiscussion->isSubmitted()) {
                    $data = $formDiscussion->getData();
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
            }else{
                $formLigne->handleRequest($request);
                if ($formLigne->isSubmitted()) {

                    $data = $formLigne->getData();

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

        }


        return $this->render($this->service->checkCustomTemplate('Chat/chat.html.twig'), [
            'formDiscussion' => $formDiscussion->createView(),
            'formLigne' => $formLigne->createView(),
        ]);

    }


}