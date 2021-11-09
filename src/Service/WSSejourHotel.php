<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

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
        return call_user_func($this->webService, 'SHT', 'HotelSearch',$params);
    }

    public
    function ListCityHotel($params)
    {
        return call_user_func($this->webService, 'SHT', 'ListCityHotel',$params);
    }

    public
    function PackTopVente()
    {
        return call_user_func($this->webService, 'SHT', 'PackTopVente');
    }

    public
    function HotelDetail($params)
    {
        return call_user_func($this->webService, 'SHT', 'HotelDetail',$params);
    }

    public
    function BookingCreation($params)
    {
        return call_user_func($this->webService, 'SHT', 'BookingCreation',$params);
    }
}



