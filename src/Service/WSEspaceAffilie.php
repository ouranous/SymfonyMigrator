<?php

namespace App\Service;

class WSEspaceAffilie
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
    }

   public function ProfileAgence($params=[]){
        return call_user_func($this->webService, 'AFFILIE', 'ProfileAgence',$params);
        /*$request=[
            'amicale'=>[
                'libelle'=>'',
                'tel'=>'',
                'fax'=>'',
                'email'=>'',
                'matriculeFiscale'=>'',
                'registreCommercie'=>'',
                'adresse'=>''
            ]
        ]*/
    }

    public
    function Factures($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Factures',$params);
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
        return call_user_func($this->webService, 'AFFILIE', 'Reservations',$params);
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

    public
    function Reglements($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Reglements',$params);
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



