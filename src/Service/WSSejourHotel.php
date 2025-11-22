<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class WSSejourHotel
{
    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->requestStack = $requestStack;
    }

    public
    function HotelSearch($params)
    {
        if (isset($_SERVER['AVAILABLE_HOTELS']) and !isset($params['SearchDetails']['BookingDetails']['Hotel']))
            $params['SearchDetails']['BookingDetails']['Hotel'] = explode(',', (string) $_SERVER['AVAILABLE_HOTELS']);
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
        return call_user_func($this->webService, 'SHT', 'PackTopVente', [], $this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function PackPromo()
    {
        return call_user_func($this->webService, 'SHT', 'PackPromo', [], $this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function TarifsChambre($param)
    {
        return call_user_func($this->webService, 'SHT', 'TarifsChambre', $param, "h{$param['Hotel']}-" . date('dmY'));
    }

    public
    function FlashPromo()
    {
        return call_user_func($this->webService, 'SHT', 'FlashPromo', [], $this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function HotelFlashPromo($params)
    {
        return call_user_func($this->webService, 'SHT', 'HotelFlashPromo', $params);
    }

    public
    function PackBonPlan()
    {
        return call_user_func($this->webService, 'SHT', 'PackBonPlan', [], $this->requestStack->getCurrentRequest()->getLocale());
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
    function BookingCancellation($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'SHT', 'BookingCancellation', $params, false, [], $endpoint);
    }

    public
    function SendRequestCancellation($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'SHT', 'SendRequestCancellation', $params, false, [], $endpoint);
    }

    public
    function BookingDetails($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'SHT', 'BookingDetails', $params, false, [], $endpoint);
    }

    public
    function AccepterPropositionHotel($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'SHT', 'AccepterPropositionHotel', $params, false, [], $endpoint);
    }
}