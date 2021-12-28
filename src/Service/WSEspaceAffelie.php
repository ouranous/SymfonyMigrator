<?php

namespace App\Service;

class WSEspaceAffelie
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
    }

    public
    function factures($params)
    {
        return call_user_func($this->webService, 'AFFELIE', 'factures',$params);
    }
}



