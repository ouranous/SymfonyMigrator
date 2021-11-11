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
        return call_user_func($this->webService, 'CMS', 'Ville');
    }

    public
    function Hotel()
    {
        return call_user_func($this->webService, 'CMS', 'Hotel');
    }

    public
    function BlocBootstrap()
    {
        return call_user_func($this->webService, 'CMS', 'BlocBootstrap');
    }

    public
    function Article()
    {
        return call_user_func($this->webService, 'CMS', 'Article');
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

    public
    function Referencement()
    {
        return call_user_func($this->webService, 'CMS', 'Referencement');
    }

    public function ArticlesElement()
    {
        return call_user_func($this->webService, 'CMS', 'ArticlesElement');

    }
}



