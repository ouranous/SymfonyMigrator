<?php

namespace App\Controller\Security;

use App\Service\Generale;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class LoginController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/login", name="app_login")
     */
    public function index(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        if($error)
            $this->addFlash('danger',$error->getMessage());

        if(isset($_GET['http_referer']))
            return $this->redirect($_GET['http_referer']);

        if(isset($_SERVER['MODAL_LOGIN'])){
            if (isset($_SERVER['HTTP_REFERER']))
                return $this->redirect("{$_SERVER['HTTP_REFERER']}?mdl=login");
            return $this->redirectToRoute('accueil',['mdl'=>'login']);
        }

        return $this->render($this->service->checkCustomTemplate('login/index.html.twig'), [
            'last_username' => $lastUsername
        ]);
    }
}
