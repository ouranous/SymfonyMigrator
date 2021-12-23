<?php

namespace App\Controller\Reservation;

use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class IndexController
 * @Route("/reservations")
 */
class IndexController extends AbstractController
{
    /**
     * @Route("/", name="reservation_liste")
     */
    public function reservations(WSCMS $WSCMS,WSSejourHotel $sejourHotel): Response
    {    /*$params =array("Paginator"=>["page"=>1,"CountPerPage"=>"10"],"Filters"=>["Booking"=>"1172","Hotel"=>"","FromDate"=> "","ToDate"=> "",    "FromCheckIn"=>"",
        "ToCheckIn"=>"",  "FromCheckOut"=> "","ToCheckOut"=> "", "Keyword"=>"", "State"=> ""]);
        dd($sejourHotel->BookingList($params));*/
        return $this->render('FrontCommun/Reservation/reservations.html.twig', [
            'listeHotel' => isset($WSCMS->Hotel()['Hotels'])?$WSCMS->Hotel()['Hotels']:[] ,
        ]);
    }
    /**
     * @Route("/ajax-load-book",name="ajax_load_book")
     */
    public function ajaxLoadBook(WSSejourHotel $sejourHotel,Request $request): Response
    {
        return new JsonResponse($sejourHotel->BookingList(json_decode(base64_decode($_GET['BookingList']), true)));

    }
    /**
     * @Route("/detail/{id}", name="reservation_detail")
     */
    public function detailsReservations($id, WSSejourHotel $WSSejourHotel): Response
    {
        $detailReservation = $WSSejourHotel->BookingDetails(["idResevation"=>$id]);
        return $this->render('FrontCommun/Reservation/details-reservation.html.twig', [
            'BookingList' => isset($detailReservation['Booking'])?$detailReservation['Booking']:[],
        ]);
    }
}
