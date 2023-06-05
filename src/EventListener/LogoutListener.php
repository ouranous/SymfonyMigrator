<?php


namespace App\EventListener;

use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Class LogoutListener
 * @package App\EventListener
 */
class LogoutListener
{
    /**
     * @var FlashBagInterface
     */
    private $flashBag;

    /**
     * LogoutListener constructor.
     * @param FlashBagInterface $flashBag
     */
    public function __construct(FlashBagInterface $flashBag)
    {
        $this->flashBag = $flashBag;
    }

    /**
     * @param LogoutEvent $event
     */
    public function __invoke(LogoutEvent $event)
    {
        $this->flashBag->add('success', 'Déconnexion réussie!');
    }
}