<?php

namespace App\Service;

use Symfony\Component\Security\Core\Security;

class WSAuth
{
    private $webService;
    private $idUser = 4;

    public function __construct(Security $security, Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
        if ($security->getUser())
            $this->idUser = $security->getUser()->getUserId();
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
    function changePassword($params)
    {
        return call_user_func($this->webService, 'AUTH', "password/{$this->idUser}/change", $params);
    }
}



