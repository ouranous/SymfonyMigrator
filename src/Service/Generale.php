<?php
/**
 * Created by PhpStorm.
 * User: MohamedAli
 * Date: 21/04/2020
 * Time: 06:38
 */

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Core\Security;


class Generale
{
    /**
     * GeneraleExtension constructor.
     */
    public function __construct(EntityManagerInterface $em, ContainerInterface $container, RequestStack $requestStack, Security $security, SessionInterface $session)
    {
        $this->em = $em;
        $this->security = $security;
        $this->container = $container;
        $this->requestStack = $requestStack;
        $this->session = $session;

        $endpoint = $_SERVER['DOMAINE_BACK'];
        $this->login = $_SERVER['LOGIN_XML'];
        $this->pwd = $_SERVER['PWD_XML'];

        $this->urlSHT = "$endpoint/api/hotel/";
        $this->urlVO = "$endpoint/api-vo/";
        $this->urlCMS = "$endpoint/api-cms/";
        $this->urlAUTH = "$endpoint/api-auth/";
        $this->urlAFFILIE = "$endpoint/api-espace-affilie/";
    }

    public function WebService($produit, $service, $param = array(), $cache = false)
    {
        $request = $this->requestStack->getCurrentRequest();
        $path_json_file = "cache-webservices/{$service}.json";

        if ($cache and file_exists($path_json_file) and !$request->get('not-cache'))
            return json_decode(file_get_contents($path_json_file), true);

        $connexion = [
            'login' => $this->login,
            'pwd' => $this->pwd
        ];
        if ($produit == "SHT")
            $connexion = array(
                'Credential' => [
                    'Login' => $this->login,
                    'Password' => $this->pwd
                ]
            );

        $url = "url$produit";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->$url . $service);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        $headers [] = "ClientIp:{$request->getClientIp()}";
        if ($this->security->getUser() and $this->session->get('client'))
            $headers [] = "ClientId:" . $this->session->get('client')['id'];
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($produit == "AUTH")
            curl_setopt($ch, CURLOPT_POSTFIELDS, $param);
        else
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array_merge($connexion, $param)));

        $output = curl_exec($ch);
        $info = curl_getinfo($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);


        /*
         * configAffichage.chambresTarifsHotel	configAffichage.HOTEL.BLOC_CHAMBRE_TARIFS
            configAffichage.filtreSHT	configAffichage.HOTEL.BLOC_FILTRE
            configAffichage.infoSelectChambreHotel	configAffichage.HOTEL.INFO_SELECT_CHAMBRE
            configAffichage.configDetailsSHT	configAffichage.HOTEL.DETAILS_BLOC_ALBUMS
            configAffichage.condAnnulationTarifDispo	configAffichage.HOTEL.COND_ANNUL_TARIF_DISPO
            configAffichage.configVoCarnet	configAffichage.VOYAGE.BLOC_CARNET
            configAffichage.configDetailsVo	configAffichage.VOYAGE.BLOCS_DETAILS
         */
        //dd(json_encode($param), $output, $info, $curl_error);

        try {
            if ($cache and self::isJson($output)) {
                if (!is_dir('cache-webservices'))
                    mkdir('cache-webservices', 777);
                file_put_contents($path_json_file, $output);
            }
        } catch (\Exception $exception) {
        }

        $response = json_decode($output, true);

        if (isset($response["ErrorMessage"]["Description"]))
            return array("Error" => "Error XML: " . $response["ErrorMessage"]["Description"]); //throw new \Exception()

        if (isset($response["error_message"]))
            return array("Error" => "Error XML: " . $response["error_message"]); //throw new \Exception()

        if (isset($response["Erreur"]))
            return array("Error" => $response["Erreur"]);

        return $response;
    }

    function isJson($string)
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    public function checkCustomTemplate($template)
    {
        if (file_exists("../templates/$template"))
            return $template;
        return "FrontCommun/$template";
    }

    public function saveTiming($operation, $step = "begin")
    {
        $session = $this->container->get('session');
        $timing = $session->get('timing', []);
        $timing[$operation][$step] = microtime(true);
        $session->set('timing', $timing);
    }

    public function getTiming($operation)
    {
        try {
            if (is_array($operation))
                return (int)number_format($operation['end'] - $operation['begin'], 3, '', '') . " ms";

            $session = $this->container->get('session');
            $timing = $session->get('timing', []);
            if (isset($timing[$operation]))
                return (int)number_format($timing[$operation]['end'] - $timing[$operation]['begin'], 3, '', '') . " ms";
        } catch (\Exception $exception) {
            return "";
        }
    }

    private $ciphering = 'AES-128-CTR';// Store the cipher method
    private $encryption_iv = '0734221652719037';// Non-NULL Initialization Vector for encryption

    public function encryption($string, $key)
    {
        return openssl_encrypt($string, $this->ciphering,
            $key, 0, $this->encryption_iv);
    }

    public function decryption($string, $key)
    {
        return openssl_decrypt($string, $this->ciphering,
            $key, 0, $this->encryption_iv);
    }
}