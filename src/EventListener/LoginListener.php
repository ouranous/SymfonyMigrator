<?php


namespace App\EventListener;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;

/**
 * Class LoginListener
 * @package App\EventListener
 */
class LoginListener
{
    public function __construct(private readonly Session $session, private readonly RequestStack $requestStack)
    {
    }

    public function onSecurityInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $client = $this->session->get('client');
        if (isset($_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']) and isset($client['amicale']['id']) and $client['amicale']['modules']['vol']) {
            $professionalId = $_SERVER['FLIGHTS_WORLDSOFT_PROFESSIONAL_ID'];
            $partnerId = $this->session->get('client')['amicale']['id'];
            $apiKey = $_SERVER['FLIGHTS_WORLDSOFT_API_KEY'];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "{$_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']}/rest/b2b/CreateSession?professionalId=$professionalId&partnerId=$partnerId&apiKey=$apiKey");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $output = curl_exec($ch);
            $info = curl_getinfo($ch);
            $curl_error = curl_error($ch);
            curl_close($ch);

            // dd($output,$info,$curl_error);
            $res = json_decode($output, true);
            if ($res['success'])
                setcookie("WSSESSIONID", (string) $res['sessionId'], ['expires' => 0, 'path' => "/", 'domain' => ".{$_SERVER['HTTP_HOST']}", 'secure' => false, 'httponly' => true]);
            else
                setcookie("WSSESSIONID", (string) $res['error'], ['expires' => 0, 'path' => "/", 'domain' => ".{$_SERVER['HTTP_HOST']}", 'secure' => false, 'httponly' => true]);
        }
    }
}