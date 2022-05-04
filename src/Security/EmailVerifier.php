<?php

namespace App\Security;

use App\Service\WSCMS;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;
use Twig\Environment;

class EmailVerifier
{
    private $verifyEmailHelper;
    private $mailer;
    private $WSCMS;
    private $twig;
    private $entityManager;

    public function __construct(VerifyEmailHelperInterface $helper, MailerInterface $mailer, EntityManagerInterface $manager,WSCMS $WSCMS, Environment $twig)
    {
        $this->verifyEmailHelper = $helper;
        $this->mailer = $mailer;
        $this->WSCMS = $WSCMS;
        $this->twig = $twig;
        $this->entityManager = $manager;
    }

    public function sendEmailConfirmation(string $verifyEmailRouteName, UserInterface $user, TemplatedEmail $email): void
    {
        $signatureComponents = $this->verifyEmailHelper->generateSignature(
            $verifyEmailRouteName,
            $user->getId(),
            $user->getEmail()
        );

        $context = $email->getContext();
        $context['signedUrl'] = $signatureComponents->getSignedUrl();
        $context['expiresAtMessageKey'] = $signatureComponents->getExpirationMessageKey();
        $context['expiresAtMessageData'] = $signatureComponents->getExpirationMessageData();

        $email->context($context);

        $this->WSCMS->SendMailLibre([
            'mailToClient' => true,
            'email' => $email->getTo()[0]->getAddress(),
            'subject' => $email->getSubject(),
            'body' => $this->twig->render($email->getHtmlTemplate(),$email->getContext())
        ]);

        //$this->mailer->send($email);

        $query = parse_url($context['signedUrl'])['query'];
        parse_str($query, $output);
        $user->setToken($output['token']);
        $this->entityManager->flush();
    }

    /**
     * @throws VerifyEmailExceptionInterface
     */
    public function handleEmailConfirmation(Request $request, UserInterface $user): void
    {
        $this->verifyEmailHelper->validateEmailConfirmation($request->getUri(), $user->getId(), $user->getEmail());

        $user->setIsVerified(true);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }
}
