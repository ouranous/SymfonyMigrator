<?php

namespace App\Service;

class WSVoyagesOrganise
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
    }

    public
    function getListe($params)
    {
        return call_user_func($this->webService, 'VO', 'getListe',$params);
    }

    public
    function ListePackage($params)
    {
        return call_user_func($this->webService, 'VO', 'ListePackage',$params);
    }

    public
    function getDetails($params)
    {
        return call_user_func($this->webService, 'VO', 'getDetails',$params);
    }


    public
    function saveReservation($params)
    {
        return call_user_func($this->webService, 'VO', 'saveReservation',$params);
    }





}



