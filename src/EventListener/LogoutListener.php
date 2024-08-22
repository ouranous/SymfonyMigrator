<?php


namespace App\EventListener;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Class LogoutListener
 * @package App\EventListener
 */
class LogoutListener
{
    private $requestStack;

    /**
     * LogoutListener constructor.
     * @param $requestStack
     */
    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    /**
     * @param LogoutEvent $event
     */
    public function __invoke(LogoutEvent $event)
    {
        if (isset($_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']) and isset($_COOKIE['WSSESSIONID'])) {
            $sessionId = $_COOKIE['WSSESSIONID'];
            $apiKey = $_SERVER['FLIGHTS_WORLDSOFT_API_KEY'];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "{$_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']}/rest/b2b/EndSession?sessionId=$sessionId&apiKey=$apiKey");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $output = curl_exec($ch);
            $info = curl_getinfo($ch);
            $curl_error = curl_error($ch);
            curl_close($ch);

            // dd($output,$info,$curl_error);
            setcookie("WSSESSIONID", "", 1);
        }
    }
}