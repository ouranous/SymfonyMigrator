<?php

namespace App\Controller\Reservation;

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
     * @Route("/detail", name="reservation_detail")
     */
    public function detailsReservations(): Response
    {
        return $this->render('FrontCommun/Reservation/details-reservation.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
}
