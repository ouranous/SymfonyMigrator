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

        if($error/* && $error->getMessage()!="Invalid CSRF token."*/)
            $this->addFlash('danger',$error->getMessage());

        if(isset($_GET['http_referer']))
            return $this->redirect($_GET['http_referer']);

        if(isset($_SERVER['APP_MODAL_LOGIN_REGISTER']))
            return $this->redirectToRoute('accueil',['mdl'=>'login']);

        return $this->render($this->service->checkCustomTemplate('login/index.html.twig','login/index'.($_SERVER['APP_ACCESS_CONTROL']=='ROLE_CLIENT_B2B'?'-b2b':'').'.html.twig'), [
            'last_username' => $lastUsername
        ]);
    }
}
