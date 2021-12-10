<?php

namespace App\Service;

class WSAuth
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
    }

    public
    function checkCredential($params)
    {
        return call_user_func($this->webService, 'AUTH', 'check-credential',$params);
    }

    public
    function register($params)
    {
        return call_user_func($this->webService, 'AUTH', 'register',$params);
    }
}



