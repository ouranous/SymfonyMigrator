<?php

namespace App\Service;

use function SebastianBergmann\Type\TestFixture\callback_function;

class WSEspaceAffilie
{
    private $webService;

    public function __construct(Generale $generale)
    {
        $this->webService = $generale->WebService(...);
    }

    public function Subscribe($params = [])
    {
        return call_user_func($this->webService, 'AFFILIE', 'Subscribe', $params);
    }

    public function ProfileAgence($params = [])
    {
        return call_user_func($this->webService, 'AFFILIE', 'ProfileAgence', $params);
    }

    public
    function ListeAffilies()
    {
        return call_user_func($this->webService, 'AFFILIE', 'ListeAffilies');
    }

    public function Marges($params = [])
    {
        return call_user_func($this->webService, 'AFFILIE', 'Marges', $params);
    }

    public
    function Factures($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Factures', $params, false, [], $endpoint);
    }


    public
    function Solde()
    {
        return call_user_func($this->webService, 'AFFILIE', 'Solde');
    }


    public
    function Reservations($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Reservations', $params, false, [], $endpoint);
    }

    public
    function Reglements($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Reglements', $params, false, [], $endpoint);
    }

    public
    function Utilisateurs($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Utilisateurs', $params);
    }

    public
    function ChangeEtatUtilisateur($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'ChangeEtatUtilisateur', $params);
    }

    public
    function personnelle($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'personnelle', $params);
    }

    public
    function Balance($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'Balance', $params);
    }

    public
    function ReservationsVO($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'ReservationsVO', $params);
    }

    public
    function ReservationsT($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'ReservationsT', $params);
    }

    public
    function ReservationsListe($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'ReservationsAll', $params);
    }



    public
    function DetailsReservationsTransfert($id)
    {
        return call_user_func($this->webService, 'AFFILIE', "DetailsReservationsTransfert/$id");
    }

    public
    function ReservationsPackage($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'ReservationsPackage', $params);
    }

    public
    function DetailsReservationsVO($id)
    {
        return call_user_func($this->webService, 'AFFILIE', "DetailsReservationsVO/$id");
    }

    public
    function DetailsReservationsPackage($id)
    {
        return call_user_func($this->webService, 'AFFILIE', "DetailsReservationsPackage/$id");
    }

    public
    function marge($params)
    {
        return call_user_func($this->webService, 'AFFILIE', 'marge', $params);
    }

    public
    function validationAmicale($params, $endpoint = null)
    {
        return call_user_func($this->webService, 'AFFILIE', 'validationAmicale', $params, false, [], $endpoint);
    }
}



