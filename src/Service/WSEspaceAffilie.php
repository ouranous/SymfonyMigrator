<?php

namespace App\Service;

class WSEspaceAffilie
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
    }

    public
    function Factures($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'factures',$params);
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
    function Reservations($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'reservations',$params);
        /*$request = [
            'Paginator' => [
                'Page' => 1,
                'CountPerPage' => 10
            ],
            'Filters' => [
                'Hotel' => '',
                'State' => '',
                'FromDate' => '',
                'ToDate' => '',
                'FromCheckIn' => '',
                'ToCheckIn' => '',
                'FromCheckOut' => '',
                'ToCheckOut' => '',
                'Keyword' => ''
            ]
        ]*/
    }
}



