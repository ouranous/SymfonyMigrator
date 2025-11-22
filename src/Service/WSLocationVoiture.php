<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class WSLocationVoiture
{
    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->requestStack = $requestStack;
    }

    public
    function LieuxPriseEnCharge()
    {
        return call_user_func($this->webService, 'LV', 'LieuxPriseEnCharge',[],$this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function AvailibiltyCars($params)
    {
        return call_user_func($this->webService, 'LV', 'AvailibiltyCars',$params);
    }

    public
    function CheckRate($params)
    {
        return call_user_func($this->webService, 'LV', 'CheckRate',$params);
    }

    public
    function saveCars($params)
    {
        return call_user_func($this->webService, 'LV', 'saveCars',$params);
    }

    public
    function ConfirmBook($params)
    {
        return call_user_func($this->webService, 'LV', 'ConfirmBook',$params);
    }

    public
    function ReservationDetails($data)
    {
        return call_user_func($this->webService, 'LV', 'ReservationDetails',$data);
    }

}



