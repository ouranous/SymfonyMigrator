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
use Twig\TwigFunction;
use Twig\Extension\AbstractExtension;

class GeneraleExtension extends AbstractExtension
{
    private $em;
    private $sejourHotel;
    private $agence;
    private $blocHtml;


    /**
     * GeneraleExtension constructor.
     * @param $em
     * @param $sejourHotel
     * @param $agence
     * @param $blocHtml
     */
    public function __construct(EntityManagerInterface $em, WSSejourHotel $sejourHotel,WSCMS $agence,WSCMS $blocHtml)
    {
        $this->em = $em;
        $this->sejourHotel = $sejourHotel;
        $this->agence = $agence;
        $this->blocHtml = $blocHtml;
    }

    public function getFunctions()
    {
        return [
            new TwigFunction('getVillesHotels', [$this, 'getVillesHotels']),
            new TwigFunction('roomsToArray', [$this, 'roomsToArray']),
            new TwigFunction('file_exists', 'file_exists'),
            new TwigFunction('getAgence', [$this, 'getAgence']),
            new TwigFunction('getHtml', [$this, 'getHtml']),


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

    public function getVillesHotels($destination)
    {
        $villes_hotels = $this->sejourHotel->CityHotels()['CityHotels'];
        $destination = explode('-', $destination);
        $array_filter = [];
        if (count($destination) == 2) {
            $type = $destination[0];
            $id = $destination[1];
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
        $agence = $this->agence->Agence()['Agence'];
        return $agence;
    }
    public function getHtml()
    {
        $blocHtml = $this->blocHtml->BlocHtml()['BlocHtml'];
        return $blocHtml;
    }
}