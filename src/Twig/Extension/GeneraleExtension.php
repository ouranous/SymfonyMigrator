<?php
/**
 * Created by PhpStorm.
 * User: MohamedAli
 * Date: 21/04/2020
 * Time: 01:46
 */

namespace App\Twig\Extension;

use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\Extension\AbstractExtension;

class GeneraleExtension extends AbstractExtension
{
    /**
     * GeneraleExtension constructor.
     * @param $em
     * @param $sejourHotel
     * @param $cms
     */
    public function __construct(EntityManagerInterface $em, WSSejourHotel $sejourHotel, WSCMS $cms, SessionInterface $session)
    {
        $this->em = $em;
        $this->sejourHotel = $sejourHotel;
        $this->cms = $cms;
        $this->session = $session;

    }

    public function getFilters()
    {
        return array(
            new TwigFilter('devise', array($this, 'devise'))
        );
    }

    public function getFunctions()
    {
        return [
            new TwigFunction('getVillesHotels', [$this, 'getVillesHotels']),
            new TwigFunction('getReferencement', [$this, 'getReferencement']),
            new TwigFunction('roomsToArray', [$this, 'roomsToArray']),
            new TwigFunction('file_exists', 'file_exists'),
            new TwigFunction('getAgence', [$this, 'getAgence']),
            new TwigFunction('getPointVente', [$this, 'getPointVente']),
            new TwigFunction('getlienUtils', [$this, 'getlienUtils']),
            new TwigFunction('ArticlesElement', [$this, 'ArticlesElement']),
            new TwigFunction('getReseauxSociaux', [$this, 'getReseauxSociaux']),
            new TwigFunction('getDevise', [$this, 'getDevise']),
            new TwigFunction('getCoursEchange', [$this, 'getCoursEchange']),
            new TwigFunction('getConfigAffichage', [$this, 'getConfigAffichage'])
        ];
    }

    public function roomsToArray($rooms)
    {
        $occChambre = explode(';', $rooms);
        $rooms = [];
        foreach ($occChambre as $occChr) {
            $occPax = explode(',', $occChr);
            if ($occPax[0] == "")
                $occPax[0] = "0";
            $occPaxEnf = array_slice($occPax, 1);
            $rooms[] = [
                'Adult' => $occPax[0],
                'children' => count($occPaxEnf),
                'Child' => $occPaxEnf
            ];
        }
        return $rooms;
    }

    public function getReferencement()
    {
        return $this->cms->Referencement()['Referencement'];
    }

    public function getConfigAffichage(){
        $configAffichage=array();
        if (!is_null($_configAffichage=$this->cms->ConfigFrontOffice()))
            $configAffichage=$_configAffichage['ConfigFrontOffice'];

        return $configAffichage;
    }

    public function getCoursEchange()
    {
        $default_devise = [
            "code" => "TND",
            "montant" => 1,
            "scale" => 3,
            "tndToDevise" => true,
            "periodes" => []
        ];
        $devises = array_column($this->cms->Devise()['Devises'], null, 'code');
        $devise = $this->session->get('devise', $default_devise);
        if (isset($devises[$devise['code']]))
            $devise = $devises[$devise['code']];

        $_devise = array_filter($devise['periodes'], function ($d) {
            $today = new\DateTime();
            return new \DateTime($d['dateDebut'])  <= $today && new \DateTime($d['dateFin'])  >= $today;
        });

        if (!empty($_devise)){
            $devise['montant'] = current($_devise)['montant'];
            $devise['tndToDevise'] = current($_devise)['tndToDevise'];
        }

        return [
            'operation' => $devise['tndToDevise'] ? '*' : '/',
            'montant' => $devise['montant'],
            'scale' => $devise['scale']
        ];
    }

    public function devise($montant, $showSymbole = true, $round = false)
    {
        $session = $this->container->get('session');
        if ($session->has('devise')) {
            $devise = $session->get('devise');

            if (!$round)
                $scale = $devise['scale'];
            else
                $scale = 0;

            if (!isset($devise['tndToDevise']) or $devise['tndToDevise'])
                $montant = $montant * $devise['montant'];
            else
                $montant = $montant / $devise['montant'];

            if ($showSymbole)
                return number_format($montant, $scale, '.', '') . ' ' . $devise['symbole'];
            else
                return number_format($montant, $scale, '.', '');
        }

        if ($showSymbole)
            return $montant . getSymbole();
        else
            return $montant;
    }

    public function getVillesHotels($produit, $onlySearchCity, $destination)
    {
        $villes_hotels = [];
        if ($produit == 'SHT') {
            $villes_hotels = $this->cms->Ville()['Villes'];
            if (!$onlySearchCity)
                $villes_hotels = array_merge($villes_hotels, $this->cms->Hotel()['Hotels']);
        }


        $destination = explode('-', $destination);
        $array_filter = [];
        if (count($destination) == 2) {
            $type = $destination[0];
            $id = $destination[1];

            if ($produit == 'SHE')
                $villes_hotels = $this->sejourHotel->ListCityHotel([
                    'Keywords' => $id,
                    'onlySearchCity' => $onlySearchCity
                ])['ListCityHotel'];

            $array_filter = array_filter($villes_hotels, function ($item) use ($type, $id) {
                return $item['type'] == $type and $item['id'] == $id;
            });
        }

        if (!empty($array_filter))
            $selected_destination = current($array_filter);
        else {
            $key = array_search('Hammamet', array_column($villes_hotels, 'name'));
            $selected_destination = $key ? $villes_hotels[$key] : null;
        }

        return [
            'destinations' => $villes_hotels,
            'selected_destination' => $selected_destination
        ];
    }

    public function getAgence()
    {
        $agence = $this->cms->Agence()['Agence'];
        return $agence;
    }

    public function getPointVente()
    {
        $pointvente = $this->cms->PointVente()['PointsVente'];
        return $pointvente;
    }


    public function getlienUtils()

    {
        $lienutils = $this->cms->LienElement()['LiensElement'];
        return $lienutils;
    }

    public function ArticlesElement()
    {
        $article = $this->cms->ArticlesElement()['ArticlesElement'];
        return $article;
    }

    public function getReseauxSociaux()
    {
        $reseauxsociaux = $this->cms->ReseauxSociaux()['ReseauxSociaux'];
        return $reseauxsociaux;
    }

    public function getDevise()
    {
        $devise = $this->cms->Devise()['Devises'];
        return $devise;

    }


}