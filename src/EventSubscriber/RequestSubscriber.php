<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Security;

class RequestSubscriber implements EventSubscriberInterface
{
    public function __construct(AuthorizationCheckerInterface $authorizationChecker, RouterInterface $router, Security $security)
    {
        $this->authorizationChecker = $authorizationChecker;
        $this->router = $router;
        $this->security = $security;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event)
    {
        if (
            isset($_SERVER['FORCE_AUTH_CLIENT_B2B']) and $_SERVER['FORCE_AUTH_CLIENT_B2B'] == "true" and
            !in_array($event->getRequest()->get('_route'), ['app_login', 'app_register']) and
            !$this->authorizationChecker->isGranted('ROLE_CLIENT_B2B')
        )
            $event->setResponse(new RedirectResponse($this->router->generate('app_login')));
    }
}