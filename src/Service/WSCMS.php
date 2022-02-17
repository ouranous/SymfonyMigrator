<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

class WSCMS
{
    public function __construct(Generale $generale,SessionInterface $session)
    {
        $this->webService = [$generale, 'WebService'];
        $this->session = $session;
    }


    public
    function Ville()
    {
        return call_user_func($this->webService, 'CMS', 'Ville',[],true);
    }

    public
    function Hotel()
    {
        return call_user_func($this->webService, 'CMS', 'Hotel',[],true);
    }

    public
    function BlocBootstrap()
    {
        return call_user_func($this->webService, 'CMS', 'BlocBootstrap',[],true);
    }

    public
    function Article()
    {
        return call_user_func($this->webService, 'CMS', 'Article',[],true);
    }

    public
    function BlocHtml()
    {
        return call_user_func($this->webService, 'CMS', 'BlocHtml',[],true);
    }

    public
    function Partenaire()
    {
        return call_user_func($this->webService, 'CMS', 'Partenaire',[],true);
    }

    public
    function LienElement()
    {
        return call_user_func($this->webService, 'CMS', 'LienElement',[],true);
    }

    public
    function Slider()
    {
        return call_user_func($this->webService, 'CMS', 'Slider',[],true);
    }

    public
    function Element()
    {
        return call_user_func($this->webService, 'CMS', 'Element',[],true);
    }

    public
    function Agence()
    {
        return call_user_func($this->webService, 'CMS', 'Agence',[],true);
    }

    public
    function PointVente()
    {
        return call_user_func($this->webService, 'CMS', 'PointVente',[],true);
    }

    public
    function ModePayement($params)
    {
        return call_user_func($this->webService, 'CMS', 'ModePayement',$params);
    }

    public
    function Referencement()
    {
        return call_user_func($this->webService, 'CMS', 'Referencement',[],true);
    }

    public
    function ArticlesElement()
    {
        return call_user_func($this->webService, 'CMS', 'ArticlesElement',[],true);

    }

    public
    function ConfigFrontOffice()
    {

        $config=call_user_func($this->webService, 'CMS', 'ConfigFrontOffice',[],true)['ConfigFrontOffice'];
        //dd($config);
        return $config;
    }

    public
    function ReseauxSociaux()
    {
        return call_user_func($this->webService, 'CMS', 'ReseauxSociaux',[],true);
    }

    public
    function Devise()
    {
        return call_user_func($this->webService, 'CMS', 'Devise',[],true);
    }

    public
    function SendMailLibre($params)
    {
        return call_user_func($this->webService, 'CMS', 'SendMailLibre',$params);
    }
}



