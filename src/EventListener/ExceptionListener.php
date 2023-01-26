<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ExceptionListener
{
    public $router;
    public $container;
    protected $requestStack;

    /**
     * RoutingSubscriber constructor.
     * @param $container
     */
    public function __construct(ContainerInterface $container, RequestStack $requestStack)
    {
        $this->router = $container->get('router');
        $this->requestStack = $requestStack;
        $this->container = $container;
    }

    public function onKernelException(ExceptionEvent $event)
    {
        $exception = $event->getThrowable();

        if ($exception instanceof NotFoundHttpException)
            $event->setResponse(new RedirectResponse($this->container->get('router')->generate('accueil')));
    }
}
