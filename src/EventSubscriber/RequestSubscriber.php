<?php

namespace App\EventSubscriber;

use App\Service\WSCMS;
use Twig\Environment;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Security;

class RequestSubscriber implements EventSubscriberInterface
{
    public function __construct(AuthorizationCheckerInterface $authorizationChecker, RouterInterface $router, Security $security, SessionInterface $session, WSCMS $WSCMS,Environment $twig)
    {
        $this->authorizationChecker = $authorizationChecker;
        $this->router = $router;
        $this->twig = $twig;
        $this->security = $security;
        $this->session = $session;
        $this->WSCMS = $WSCMS;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event)
    {
        $request = $event->getRequest();
        if ($this->session->has('langue-translat'))
            $request->setLocale($this->session->get('langue-translat'));

        if (!in_array($request->get('_route'),['maintenance_site']) and file_exists('cache-webservices/site-en-maintenance.php')) {
            $result = include 'cache-webservices/site-en-maintenance.php';
            $ips = $result['ips'];
            $dateF = $result['dateFin'];
            $datetime = new \DateTime();
            $timezone = new \DateTimeZone('Africa/Tunis');
            $datetime->setTimezone($timezone);

            if (!$request->isXmlHttpRequest() and
                !in_array($request->getClientIp(), $ips) and
                (is_null($dateF) or new \DateTime($dateF->format('Y-m-d H:i')) > new \DateTime($datetime->format('Y-m-d H:i'))))
                $event->setResponse(new Response($this->twig->render("maintenance.html.twig", ['dateFin' => $dateF])));
        }

        if (isset($_SERVER['CHECK_CLIENT_BY_HOST']) and
            $_SERVER['CHECK_CLIENT_BY_HOST'] == "true" and
            !$this->session->has('amicale') and
            !empty($amicale = $this->WSCMS->Amicale()))
            $this->session->set('amicale', $amicale);

        if (!$this->session->has('devise')) {
            $devises = array_column($this->WSCMS->Devise()['Devises'], null, 'code');
            $devise = array_filter($devises, function ($devise) {
                return $devise['default'];
            });
            if (!empty($devise))
                $this->session->set('devise', current($devise));
            else
                $this->session->set('devise', [
                    "code" => "TND",
                    "montant" => 1,
                    "scale" => 3,
                    "symbole" => "DT",
                    "tndToDevise" => true,
                    "periodes" => []
                ]);

            $agence = $this->WSCMS->Agence()['Agence'];
            $this->session->set('devise-agence', $devises[isset($agence['devise']) ? $agence['devise'] : 'TND']);
        }

        $this->session->set('last_route_params.' . $request->get('_route'), $request->get('_route_params'));
//        if (
//            isset($_SERVER['FORCE_AUTH_CLIENT_B2B']) and $_SERVER['FORCE_AUTH_CLIENT_B2B'] == "true" and
//            !is_null($request->get('_route')) and
//            !in_array($request->get('_route'), ['app_login', 'app_register','fos_js_routing_js','config_traduction','check_cache_webservices','reset_cache_webservices']) and
//            !$this->authorizationChecker->isGranted('ROLE_CLIENT_B2B')
//        )
//            $event->setResponse(new RedirectResponse($this->router->generate('app_login')));

    }
}