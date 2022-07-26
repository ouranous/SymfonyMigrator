<?php

namespace App\Controller;

use App\Security\EmailVerifier;
use App\Service\Generale;
use App\Service\WSAuth;
use App\Service\WSCMS;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class SubscribeController extends AbstractController
{
    /**
     * @Route("/subscribe", name="subscribe")
     */
    public function register(WSCMS $WSCMS, WSAuth $auth): Response
    {
        return $this->render($this->service->checkCustomTemplate('subscribe/subscribe.html.twig'), [
            'pays'=>$WSCMS->Ville()
        ]);
    }


}
