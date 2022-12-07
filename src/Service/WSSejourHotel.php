<?php

namespace App\Service;

class WSSejourHotel
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = [$generale, 'WebService'];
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
        return call_user_func($this->webService, 'SHT', 'PackTopVente', [], true);
    }

    public
    function TarifsChambre()
    {
        return call_user_func($this->webService, 'SHT', 'TarifsChambre', [], true, [], true);
    }

    public
    function FlashPromo()
    {
        return call_user_func($this->webService, 'SHT', 'FlashPromo', [], true);
    }

    public
    function HotelFlashPromo($params)
    {
        return call_user_func($this->webService, 'SHT', 'HotelFlashPromo', $params);
    }

    public
    function PackBonPlan()
    {
        return call_user_func($this->webService, 'SHT', 'PackBonPlan', [], true);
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



