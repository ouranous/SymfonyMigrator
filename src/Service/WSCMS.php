<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class WSCMS
{
    protected $login;
    protected $pwd;
    protected $url;
    protected $requestStack;

    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
        $this->login = $_SERVER['login_xml'];
        $this->pwd = $_SERVER['pwd_xml'];
        $this->url = $_SERVER['domaine'] . '/api/hotel/';
    }

    function getService($service, $param = array(), $cache = false)
    {
        $nameService = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)[1]["function"];

        $path_json_file = "jsonfiles/{$nameService}.json";

        if ($cache and file_exists($path_json_file) and !$this->requestStack->getCurrentRequest()->get('not-cache'))
            return json_decode(json_decode(file_get_contents($path_json_file), true), true);

        $connexion = array(
            'Credential'=>[
                'Login' => $this->login,
                'Password' => $this->pwd
            ]
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->url . $service);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array_merge($connexion, $param)));
        $output = curl_exec($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        if ($cache and !is_dir('jsonfiles'))
            mkdir('jsonfiles', 777);

        if ($cache and empty($param))
            file_put_contents($path_json_file, json_encode($output));

        $response = json_decode($output, true);

        if (isset($response["ErrorMessage"]["Description"]))
            return array("Error" => "Error XML: " . $response["ErrorMessage"]["Description"]);

        if (isset($response["Erreur"]))
            return array("Error" => $response["Erreur"]);

        return $response;
    }

    public
    function BlocBootstrap()
    {
        return $this->getService('BlocBootstrap');
    }

    public
    function BlocHtml()
    {
        return $this->getService('BlocHtml');
    }

    public
    function LienElement()
    {
        return $this->getService('LienElement');
    }

     public
    function Slider()
    {
        return $this->getService('Slider');
    }

     public
    function PackTopVente()
    {
        return $this->getService('PackTopVente');
    }

    public
    function Element()
    {
        return $this->getService('Element');
    }

    public
    function Agence()
    {
        return $this->getService('Agence');
    }
}



