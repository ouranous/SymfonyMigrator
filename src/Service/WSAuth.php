<?php

namespace App\Service;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class WSAuth
{
    private $webService;

    public function __construct( Generale $generale,private readonly UrlGeneratorInterface $router)
    {
        $this->webService = $generale->WebService(...);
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
    function infosUserAffilier($params)
    {
        return call_user_func($this->webService, 'AUTH', 'infos-user-affilier', $params);
    }

    public
    function changePassword($params,$userId,$username)
    {
        return call_user_func($this->webService, 'AUTH', "password/{$userId}/change", $params,false,["USERNAME:{$username}","Content-Type: application/json"]);
    }

    public
    function resetPassword($params)
    {
        return call_user_func($this->webService, 'AUTH', "password/reset/request",$params);
    }

    public
    function confirmResetPassword($params)
    {
        return call_user_func($this->webService, 'AUTH', "password/reset/confirm",$params,false,["Content-Type: application/json"]);
    }
}



