<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\Generale;
use App\Service\WSAuth;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\PassportInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class ApiKeyAuthenticator extends AbstractAuthenticator
{
    private $passwordHasher;
    private $auth;
    private $em;
    private $router;
    private $session;
    private $WSCMS;
    private $espaceAffilie;
    private $userRepository;

    /**
     * ApiKeyAuthenticator constructor.
     */
    public function __construct(EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher, WSEspaceAffilie $espaceAffilie, WSAuth $auth, WSCMS $WSCMS, UrlGeneratorInterface $router, Session $session, UserRepository $userRepository)
    {
        $this->passwordHasher = $passwordHasher;
        $this->auth = $auth;
        $this->em = $em;
        $this->router = $router;
        $this->session = $session;
        $this->WSCMS = $WSCMS;
        $this->espaceAffilie = $espaceAffilie;
        $this->userRepository = $userRepository;
    }

    /**
     * Called on every request to decide if this authenticator should be
     * used for the request. Returning `false` will cause this authenticator
     * to be skipped.
     */
    public function supports(Request $request): ?bool
    {
        return ($request->request->has('_username') and $request->request->has('_password'));
    }

    public function authenticate(Request $request): PassportInterface
    {
        $email = $request->request->get('_email');
        $username = $request->request->get('_username');
        $password = $request->request->get('_password');
        $conn = $this->em->getConnection();
        $user = $this->userRepository->findOneBy(['username' => $username]);

        $domaines_back = array_filter(
            $_SERVER,
            function ($key) {
                return strpos($key, 'DOMAINE_BACK') !== false;
            },
            ARRAY_FILTER_USE_KEY
        );

        if (count($domaines_back) > 1) {
            if ($user and $user->getDomaineBack())
                $domaines_back = [$user->getDomaineBack() => ''];

            foreach ($domaines_back as $key => $value) {
                $this->session->set('DOMAINE_BACK', $key);
                $checkCredential = $this->auth->checkCredential([
                    'login' => $username,
                    'password' => $password
                ]);
                if (isset($checkCredential['username']))
                    break;
            }
        } else
            $checkCredential = $this->auth->checkCredential([
                'login' => $username,
                'password' => $password
            ]);


        /*if ($_SERVER['CHECK_CLIENT_BY_HOST'] == "true") {
            $infosAmicale = $this->WSCMS->Amicale();
            if (isset($infosAmicale['libelle']) && isset($checkCredential['client']['id']) && !in_array($checkCredential['client']['id'], $infosAmicale['clients']))
                throw new CustomUserMessageAuthenticationException('Client introuvable !!');
        }*/

        if (isset($checkCredential['username'])) {
            /*$user = $this->userRepository->findOneBy(['email' => $checkCredential['email']]);
            if (!$user)*/

            $this->session->set('client', $checkCredential['client']);
            $roles = $checkCredential['roles'];
            if ($checkCredential['client']) {
                if ($checkCredential['client']['amicale']) {
                    if ($checkCredential['client']['amicale']['agenceB2B'])
                        $roles[] = 'ROLE_CLIENT_B2B';
                    else
                        $roles[] = 'ROLE_CLIENT_AMICALE';
                    $this->session->set('solde', $this->espaceAffilie->Solde());

                    if (isset($checkCredential['client']['amicale']["configs"]["ADMINISTRATOR_AGENCY"]) && strtoupper($checkCredential['client']['amicale']["configs"]["ADMINISTRATOR_AGENCY"]) == "TRUE")
                        $this->session->set('ADMINISTRATOR_AGENCY', true);

                    if ($checkCredential['client']['responsable'])
                        if ($checkCredential['client']['amicale']['agenceB2B'])
                            $roles[] = 'ROLE_CLIENT_B2B_RESPONSABLE';
                        else
                            $roles[] = 'ROLE_CLIENT_AMICALE_RESPONSABLE';
                } else
                    $roles[] = 'ROLE_CLIENT_B2C';
            }

            if (isset($_SERVER['AUTHENTICATOR_BY_EMAIL']) and $_SERVER['AUTHENTICATOR_BY_EMAIL'] == 'true' and
                isset($checkCredential['client']['amicale']['email']) and
                $checkCredential['client']['amicale']['email'] != $email)
                throw new CustomUserMessageAuthenticationException("Utilisateur introuvable");

            $flush = false;
            if (!$user) {
                $user = new User();
                $this->em->persist($user);

                $hashedPassword = $this->passwordHasher->hashPassword(
                    $user,
                    $password
                );

                $user
                    ->setUserId($checkCredential['id'])
                    ->setNomPrenom($checkCredential['nomPrenom'])
                    ->setEmail($checkCredential['email'])
                    ->setUsername($username)
                    ->setPassword($hashedPassword)
                    ->setIsVerified(true)
                    ->setDomaineBack($this->session->get('DOMAINE_BACK', 'DOMAINE_BACK'))
                    ->setRoles($roles);
                $flush = true;
            } elseif (
                !$user->getUserId() or
                $user->getNomPrenom() != $checkCredential['nomPrenom'] or
                $user->getEmail() != $checkCredential['email'] or
                $user->getRoles() != $roles
            ) {
                $user->setNomPrenom($checkCredential['nomPrenom'])
                    ->setUserId($checkCredential['id'])
                    ->setEmail($checkCredential['email'])
                    ->setRoles($roles);
                $flush = true;
            }

            try {
                if ($flush)
                    $this->em->flush();
            } catch (\Exception $exception) {
                $stmt = $conn->prepare("delete from user where username='$username' or email='{$checkCredential['email']}'");
                $stmt->execute();
            }
            $this->session->remove('devise');
            $this->session->remove('devise-agence');
        } elseif (isset($checkCredential['Error']))
            throw new CustomUserMessageAuthenticationException($checkCredential['Error']);

        if (null === $username) {
            // The token header was empty, authentication fails with HTTP Status
            // Code 401 "Unauthorized"
            throw new CustomUserMessageAuthenticationException('No API token provided');
        }

        return new SelfValidatingPassport(new UserBadge($username));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // on success, let the request continue
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $username = $request->request->get('_username');
        $password = $request->request->get('_password');

        $conn = $this->em->getConnection();
        $stmt = $conn->prepare("delete from user where username='$username'");
        $stmt->execute();

        $d = date('Ymd-His');
        if (is_dir('LogAuthenticationFailure'))
            file_put_contents("LogAuthenticationFailure/log_$d.txt", "username: $username\n\rpassword: $password\n\rexception: {$exception->getMessage()}");
        $request->getSession()->set(Security::AUTHENTICATION_ERROR, $exception);

        if (isset($_POST['http_referer']))
            return new RedirectResponse(
                $this->router->generate('app_login', ['http_referer' => $_SERVER['HTTP_REFERER']])
            );
        else
            return new RedirectResponse(
                $this->router->generate('app_login')
            );
        /*$data = [
            // you may want to customize or obfuscate the message first
            'message' => strtr($exception->getMessageKey(), $exception->getMessageData())

            // or to translate this message
            // $this->translator->trans($exception->getMessageKey(), $exception->getMessageData())
        ];

        return new JsonResponse($data, Response::HTTP_UNAUTHORIZED);*/
    }
}