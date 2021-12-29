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
    function Factures($params)
    {
        return call_user_func($this->webService, 'AFFELIE', 'factures',$params);
        /*$request=[
            'Paginator'=>[
                'Page'=>1,
                'CountPerPage'=>10
            ],
            'Filters'=>[
                'Keyword'=>''
            ]
        ]*/
    }
    public
    function BookingList($params)
    {
        return call_user_func($this->webService, 'SHT', 'BookingList', $params);
    }

    public function BookingDetails($params)
    {
        return call_user_func($this->webService, 'SHT', 'BookingDetails',$params);

    }
}



