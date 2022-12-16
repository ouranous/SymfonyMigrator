<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class WSSejourHotel
{
    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = [$generale, 'WebService'];
        $this->requestStack = $requestStack;
        $this->locale = $requestStack->getCurrentRequest()->getLocale();
    }

    public
    function HotelSearch($params)
    {
        return call_user_func($this->webService, 'SHT', 'HotelSearch', $params);
    }

    public
    function ListCityHotel($params)
    {
        return call_user_func($this->webService, 'SHT', 'ListCityHotel', $params);
    }

    public
    function PackTopVente()
    {
        return call_user_func($this->webService, 'SHT', 'PackTopVente', [], $this->locale);
    }

    public
    function TarifsChambre()
    {
        return call_user_func($this->webService, 'SHT', 'TarifsChambre', [], date('dmY'));
    }

    public
    function FlashPromo()
    {
        return call_user_func($this->webService, 'SHT', 'FlashPromo', [], $this->locale);
    }

    public
    function HotelFlashPromo($params)
    {
        return call_user_func($this->webService, 'SHT', 'HotelFlashPromo', $params);
    }

    public
    function PackBonPlan()
    {
        return call_user_func($this->webService, 'SHT', 'PackBonPlan', [], $this->locale);
    }

    public
    function HotelDetail($params)
    {
        return call_user_func($this->webService, 'SHT', 'HotelDetail', $params);
    }

    public
    function CalendrieHotel($params)
    {
        return call_user_func($this->webService, 'OldSHT', 'tarifJourFromformulaireNewReservation', $params);
    }

    public
    function BookingCreation($params)
    {
        return call_user_func($this->webService, 'SHT', 'BookingCreation', $params);
    }

    public
    function BookingDetails($params)
    {
        return call_user_func($this->webService, 'SHT', 'BookingDetails', $params);
    }


}



