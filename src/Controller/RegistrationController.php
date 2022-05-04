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

class RegistrationController extends AbstractController
{
     private $emailVerifier;

    public function __construct(EmailVerifier $emailVerifier,Generale $service)
    {
        $this->emailVerifier = $emailVerifier;
        $this->service = $service;
    }

    /**
     * @Route("/register", name="app_register")
     */
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasherInterface, WSAuth $auth,WSCMS $WSCMS): Response
    {
        $user = new User();
        $form = $this->get('form.factory')->createNamed('', RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $params = $request->request->all();
            unset($params['_token']);
            $register = $auth->register($params);
            if (isset($register['Error']))
                $this->addFlash('danger', $register['Error']);
            else {
                // encode the plain password
                $user->setPassword(
                    $userPasswordHasherInterface->hashPassword(
                        $user,
                        $form->get('plainPassword')->getData()
                    )
                );

                $entityManager = $this->getDoctrine()->getManager();
                $entityManager->persist($user);
                $entityManager->flush();
                // generate a signed url and email it to the user

                $WSCMS->SendMailLibre([
                    'mailToClient'=>true,
                   'email' => $user->getEmail(),
                   'subject' => 'Veuillez confirmer votre email',
                   'body' => $this->service->checkCustomTemplate('registration/confirmation_email.html.twig')
               ]);

                /*$this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                    (new TemplatedEmail())
                        ->from(new Address($agence['contactEmail'], $agence['nom']))
                        ->to($user->getEmail())
                        ->subject('Veuillez confirmer votre email')
                        ->htmlTemplate($this->service->checkCustomTemplate('registration/confirmation_email.html.twig'))
                );*/

                $this->addFlash('info', 'un e-mail vient d\'être envoyé contenant un lien que vous pouvez utiliser pour validation du compte');
                return $this->redirectToRoute('accueil');
            }
        }

        return $this->render($this->service->checkCustomTemplate('registration/register.html.twig'), [
            'registrationForm' => $form->createView(),
        ]);
    }

    /**
     * @Route("/verify/email", name="app_verify_email")
     */
    public function verifyUserEmail(Request $request): Response
    {
        $entityManager = $this->getDoctrine()->getManager();
        $user=$entityManager->getRepository(User::class)->findOneByToken($request->query->get('token'));
//        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        // validate email confirmation link, sets User::isVerified=true and persists
        try {
            $this->emailVerifier->handleEmailConfirmation($request, $user);
//            $this->emailVerifier->handleEmailConfirmation($request, $this->getUser());
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('verify_email_error', $exception->getReason());


            return $this->redirectToRoute('app_register');
        }

        // @TODO Change the redirect on success and handle or remove the flash message in your templates
        $this->addFlash('success', 'Your email address has been verified.');

        return $this->redirectToRoute('app_login');
    }
}
