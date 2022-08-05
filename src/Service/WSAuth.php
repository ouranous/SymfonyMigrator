<?php

namespace App\Service;

class WSAuth
{
    private $webService;

    public function __construct( Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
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
    function confirmResetPassword($token,$params)
    {
        return call_user_func($this->webService, 'AUTH', "password/reset/confirm/$token",$params);
    }
}



