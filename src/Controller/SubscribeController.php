<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\EmailVerifier;
use App\Service\Generale;
use App\Service\WSAuth;
use App\Service\WSCMS;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class SubscribeController extends AbstractController
{
    private $emailVerifier;

    public function __construct(EmailVerifier $emailVerifier, Generale $service)
    {
        $this->emailVerifier = $emailVerifier;
        $this->service = $service;
    }

    /**
     * @Route("/subscribe", name="subscribe")
     */
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasherInterface, WSAuth $auth, WSCMS $WSCMS): Response
    {




        return $this->render($this->service->checkCustomTemplate('subscribe/subscribe.html.twig'), []);
    }


}
