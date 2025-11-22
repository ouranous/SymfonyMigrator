<?php


namespace App\Service;


use Symfony\Component\HttpFoundation\RequestStack;

class WSMaritime
{
    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->requestStack = $requestStack;
    }

    public
    function Routes()
    {
        return call_user_func($this->webService, 'M', 'Routes',[],$this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function Vehicules()
    {
        return call_user_func($this->webService, 'M', 'Vehicules',[],$this->requestStack->getCurrentRequest()->getLocale());
    }

    public
    function getRoute($param)
    {
        return call_user_func($this->webService, 'M', 'Route', $param);
    }

    public
    function getPort($param)
    {
        return call_user_func($this->webService, 'M', 'Port', $param);
    }


    public
    function routeAjax($params)
    {
        return call_user_func($this->webService, 'M', 'Ajax-route', $params);
    }
    public
    function getAvailability($params)
    {
        return call_user_func($this->webService, 'M', 'Availability-maritime', $params);
    }

    public
    function getCabineDetails($params)
    {
        return call_user_func($this->webService, 'M', 'Cabine_details', $params);
    }

    public
    function getPriceFraisService($params)
    {
        return call_user_func($this->webService, 'M', 'Price-frais-service', $params);
    }

    public
    function getMeals($params)
    {
        return call_user_func($this->webService, 'M', 'Meals', $params);
    }

    public
    function getPrice($params)
    {
        return call_user_func($this->webService, 'M', 'Price', $params);
    }

    public
    function getPricesAvecMeals($params)
    {
        return call_user_func($this->webService, 'M', 'Prices-with-meals', $params);
    }

    public
    function Details($param)
    {
        return call_user_func($this->webService, 'M', 'Details', $param);
    }

    public
    function savePreReservation($param)
    {
        return call_user_func($this->webService, 'M', 'Save-pre-reservation', $param);
    }

    public
    function detailsPreReservation($param)
    {
        return call_user_func($this->webService, 'M', 'Details-pre-reservation', $param);
    }

    public
    function detailsReservation($param)
    {
        return call_user_func($this->webService, 'M', 'Details-reservation', $param);
    }

    public
    function saveModification($param)
    {
        return call_user_func($this->webService, 'M', 'Save-modification', $param);
    }

    public
    function getVehicileByProvider($param, $differt = "")
    {
        if ($differt != "")
            $param['differt'] = $differt;
        return call_user_func($this->webService, 'M', 'Vehicules-provider', $param);
    }

    public
    function ConditionVenteOperator($param)
    {
        return call_user_func($this->webService, 'M', 'Condition-vente-operator', $param);
    }
}