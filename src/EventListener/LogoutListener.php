<?php


namespace App\EventListener;

use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Class LogoutListener
 * @package App\EventListener
 */
class LogoutListener
{
    /**
     * @param LogoutEvent $event
     */
    public function __invoke(LogoutEvent $event)
    {
        if(isset($_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE'])){
            $sessionId = $_COOKIE['WSSESSIONID'];
            $apiKey = $_SERVER['FLIGHTS_WORLDSOFT_API_KEY'];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "{$_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']}/rest/b2b/EndSession?sessionId=$sessionId&apiKey=$apiKey");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $output = curl_exec($ch);
            curl_close($ch);
            dd($output);
            setcookie("WSSESSIONID", "", 1);
        }
    }
}