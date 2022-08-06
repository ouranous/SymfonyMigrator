<?php

namespace App\Service;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class WSAuth
{
    private $webService;
    private $router;

    public function __construct( Generale $generale,UrlGeneratorInterface $router)
    {
        $this->webService = [$generale, 'WebService'];
        $this->router=$router;
    }

    public
    function checkCredential($params)
    {
        return call_user_func($this->webService, 'AUTH', 'check-credential', $params);
    }

    public
    function register($params)
    {
        return call_user_func($this->webService, 'AUTH', 'register', $params);
    }

    public
    function changePassword($params,$userId,$username)
    {
        return call_user_func($this->webService, 'AUTH', "password/{$userId}/change", json_encode($params),false,["USERNAME:{$username}","Content-Type: application/json"]);
    }

    public
    function resetPassword($params)
    {
        return call_user_func($this->webService, 'AUTH', "password/reset/request",$params);
    }

    public
    function confirmResetPassword($params)
    {
        $params['plainPassword']=[
          'first'=>'azerty',
          'second'=>'azerty'
        ];
        return call_user_func($this->webService, 'AUTH', "password/reset/confirm",json_encode($params),false,["Content-Type: application/json"]);
    }
}



