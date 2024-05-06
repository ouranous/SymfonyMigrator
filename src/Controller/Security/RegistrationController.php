<?php

namespace App\Controller\Security;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\EmailVerifier;
use App\Service\Generale;
use App\Service\WSAuth;
use App\Service\WSCMS;
use Doctrine\ORM\EntityManagerInterface;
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

    public function __construct(EmailVerifier $emailVerifier, Generale $service)
    {
        $this->emailVerifier = $emailVerifier;
        $this->service = $service;
    }

    /**
     * @Route("/register", name="app_register")
     */
    public function register(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $userPasswordHasherInterface, WSAuth $auth, WSCMS $WSCMS, Generale $generale): Response
    {
        if ($_SERVER['DISABLE_REGISTRATION'] == 'true')
            return new Response("Service Indisponible");

        $user = new User();
        $form = $this->get('form.factory')->createNamed('', RegistrationFormType::class, $user, ['csrf_protection' => true]);

        if ($request->isMethod('POST')) {
            if (isset($_POST['website']) && !empty($_POST['website'])) {
                $this->addFlash('danger', "no web site");
                return $this->redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/');
            }

            $em->createQueryBuilder()
                ->delete(User::class, 'u')
                ->where('u.username = :username')
                ->OrWhere('u.email = :email')
                ->setParameters([
                    'username' => $_POST['username'],
                    'email' => $_POST['email']
                ])
                ->getQuery()->execute();
        }
        $request->request->remove('website');
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            if ($form->isValid()) {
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
                    $entityManager->persist($user->setUserId(0));
                    $entityManager->flush();
                    // generate a signed url and email it to the user

                    $agence = $WSCMS->Agence()['Agence'];
                    $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                        (new TemplatedEmail())
                            ->from(new Address($agence['contactEmail'], $agence['nom']))
                            ->to($user->getEmail())
                            ->subject('Veuillez confirmer votre email')
                            ->htmlTemplate($this->service->checkCustomTemplate('registration/confirmation_email.html.twig'))
                    );

                    $this->addFlash('info', 'Un message avec un lien de confirmation vous a été envoyé par mail. Veuillez suivre ce lien pour activer votre compte.');
                }
            } else
                $this->addFlash('danger', (string)$form->getErrors(true, false));
            //$this->addFlash('danger', implode("\n", $generale->getErrorsForm($form)));

            if (isset($_SERVER['HTTP_REFERER']))
                return $this->redirect($_SERVER['HTTP_REFERER']);
            return $this->redirectToRoute('accueil');
        }

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];

        if (isset($_SERVER['APP_MODAL_LOGIN_REGISTER']))
            return $this->redirectToRoute('accueil', ['mdl' => 'register']);

        $b2b = '';
        if ($_SERVER['APP_ACCESS_CONTROL'] == 'ROLE_CLIENT_B2B' or $_SERVER['APP_SECOND_ACCESS_CONTROL'] == 'ROLE_CLIENT_B2B')
            $b2b = '-b2b';

        if ($request->isXmlHttpRequest())
            return new Response($this->renderView($this->service->checkCustomTemplate('registration/registration_form.html.twig'), [
                'registrationForm' => $form->createView(),
                'configAffichage' => $configAffichage
            ]));

        return $this->render($this->service->checkCustomTemplate('registration/register.html.twig', "registration/register$b2b.html.twig"), [
            'registrationForm' => $form->createView(),
            'configAffichage' => $configAffichage
        ]);
    }

    /**
     * @Route("/verify/email", name="app_verify_email")
     */
    public function verifyUserEmail(Request $request): Response
    {
        $entityManager = $this->getDoctrine()->getManager();
        $user = $entityManager->getRepository(User::class)->findOneByToken($request->query->get('token'));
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
        $this->addFlash('success', 'Votre adresse e-mail a été vérifiée.');

        return $this->redirectToRoute('app_login');
    }
}
