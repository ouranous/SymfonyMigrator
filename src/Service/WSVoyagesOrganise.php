<?php

namespace App\Service;

class WSVoyagesOrganise
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = $generale->WebService(...);
    }

    public
    function getListe($params)
    {
        return call_user_func($this->webService, 'VO', 'getListe', $params);
    }

    public
    function getDetails($params)
    {
        return call_user_func($this->webService, 'VO', 'getDetails', $params);
    }

    public
    function ListePackage($params)
    {
        return call_user_func($this->webService, 'VO', 'ListePackage', $params);
    }

    public
    function DetailsPackage($params)
    {
        return call_user_func($this->webService, 'VO', 'DetailsPackage', $params);
    }

    public
    function saveReservation($params)
    {
        return call_user_func($this->webService, 'VO', 'saveReservation', $params);
    }

    public
    function detailsReservation($params)
    {
        return call_user_func($this->webService, 'VO', 'detailsReservation', $params);
    }

    public
    function saveReservationPackage($params)
    {
        return call_user_func($this->webService, 'VO', 'saveReservationPackage', $params);
    }

    public
    function SendRequestCancellation($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'VO', 'SendRequestCancellationVO', $params, false, [], $endpoint);
    }

}



