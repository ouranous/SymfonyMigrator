<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class WSCMS
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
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
        return call_user_func($this->webService, 'CMS', 'BlocBootstrap');
    }

    public
    function BlocHtml()
    {
        return call_user_func($this->webService, 'CMS', 'BlocHtml');
    }

    public
    function LienElement()
    {
        return call_user_func($this->webService, 'CMS', 'LienElement');
    }

    public
    function Slider()
    {
        return call_user_func($this->webService, 'CMS', 'Slider');
    }

    public
    function Element()
    {
        return call_user_func($this->webService, 'CMS', 'Element');
    }

    public
    function Agence()
    {
        return call_user_func($this->webService, 'CMS', 'Agence');
    }

    public function ArticlesElement()
    {
        return call_user_func($this->webService, 'CMS', 'ArticlesElement');

    }
}



