<?php

namespace App\Controller\Reservation;

use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
    public function reservations(): Response
    {
        return $this->render('FrontCommun/Reservation/reservations.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/detail/{id}", name="reservation_detail")
     */
    public function detailsReservations($id, WSSejourHotel $WSSejourHotel): Response
    {
      $params =array("Paginator"=>["page"=>1,"CountPerPage"=>"10"],"Filters"=>["Booking"=>$id,"Hotel"=>"","FromDate"=> "","ToDate"=> "",    "FromCheckIn"=>"",
        "ToCheckIn"=>"2021-06-19",  "FromCheckOut"=> "","ToCheckOut"=> "", "Keyword"=>"", "State"=> ""]);
         $detailReservation = $WSSejourHotel->BookingDetail($params);
         dd($detailReservation);
        return $this->render('FrontCommun/Reservation/details-reservation.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
}
