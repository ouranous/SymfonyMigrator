<?php


namespace App\EventListener;

use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;

/**
 * Class LoginListener
 * @package App\EventListener
 */
class LoginListener
{
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function onSecurityInteractiveLogin(InteractiveLoginEvent $event)
    {
        if (isset($_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']) and isset($this->session->get('client')['amicale']['id'])) {
            $professionalId = $_SERVER['FLIGHTS_WORLDSOFT_PROFESSIONAL_ID'];
            $partnerId = $this->session->get('client')['amicale']['id'];
            $apiKey = $_SERVER['FLIGHTS_WORLDSOFT_API_KEY'];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "{$_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']}/rest/b2b/CreateSession?professionalId=$professionalId&partnerId=$partnerId&apiKey=$apiKey");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $output = curl_exec($ch);
            curl_close($ch);
            dd($output);
            $res = json_decode($output, true);
            if ($res['Success'])
                setcookie("WSSESSIONID", $res['sessionId'], 0, "/", "", false, true);
            else
                setcookie("WSSESSIONID", $res['error'], 0, "/", "", false, true);
        }
    }
}