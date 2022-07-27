<?php

namespace App\Service;

use function SebastianBergmann\Type\TestFixture\callback_function;

class WSEspaceAffilie
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
    }

   public function Subscribe($params=[]){
        return call_user_func($this->webService, 'AFFILIE', 'Subscribe',$params);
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
                'adresse'=>'',
                'path'=>''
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
    function Solde()
    {
        return call_user_func($this->webService, 'AFFILIE', 'Solde');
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
                'FromDate' => '',
                'ToDate' => ''
            ]
        ]*/
    }

    public
    function Utilisateurs($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Utilisateurs',$params);
    }

    public
    function personnelle($params)
    {
        return call_user_func($this->webService,'AFFILIE','personnelle',$params);
    }

    public
    function Balance($params)
    {
      return call_user_func($this->webService,'AFFILIE','Balance',$params);
    }

    public
    function ReservationsVO($params)
    {
        return call_user_func($this->webService,'AFFILIE','ReservationsVO',$params);
    }

    public
    function marge($params)
    {
        return call_user_func($this->webService,'AFFILIE','marge',$params);
    }

    public
    function validationAmicale($params)
    {
        return call_user_func($this->webService,'AFFILIE','validationAmicale',$params);
    }
}



