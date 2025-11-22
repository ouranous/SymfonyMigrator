<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;

class WSTransfert
{
    public function __construct(Generale $generale,  Session $session, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->session = $session;
        $this->requestStack = $requestStack;
    }

    public
    function Destination()
    {
        return call_user_func($this->webService, 'Transfert', 'Destination', [], $this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function CarsSearch($params)
    {
        return call_user_func($this->webService, 'Transfert', 'CarsSearch',$params);
    }

    public
    function CreateBooking($params)
    {
        return call_user_func($this->webService, 'Transfert', 'CreateBooking',$params);
    }

    public
    function BookingDetails($params)
    {
        return call_user_func($this->webService, 'Transfert', 'BookingDetails',$params);
    }

}




