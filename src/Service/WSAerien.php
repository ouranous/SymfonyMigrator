<?php


namespace App\Service;


use Symfony\Component\HttpFoundation\RequestStack;

class WSAerien
{

    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->requestStack = $requestStack;
    }

    public
    function Aeroports()
    {
        return call_user_func($this->webService, 'VOL', 'Aeroports',[],$this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function ListAirportsTypeahead($param)
    {
        return call_user_func($this->webService, 'VOL', 'ListAirportsTypeahead',$param);
    }

    public
    function Classe()
    {
        return call_user_func($this->webService, 'VOL', 'Classe',[],$this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function AvailibilityVol($param)
    {
        return call_user_func($this->webService, 'VOL', 'Availibility-vol', $param);
    }

    public
    function ConditionVol($param)
    {
        return call_user_func($this->webService, 'VOL', 'Condition-vol', $param);
    }

    public
    function VolBookable($param)
    {
        return call_user_func($this->webService, 'VOL', 'Vol-bookable', $param);
    }

    public
    function SaveReservation($param)
    {
        return call_user_func($this->webService, 'VOL', 'Save-reservation', $param);
    }

    public
    function DetailsReservation($param)
    {
        return call_user_func($this->webService, 'VOL', 'Details-reservation', $param);
    }

    public
    function Autocomplete($term)
    {
        return call_user_func($this->webService, 'VOL', 'Autocomplete', $term);
    }
}