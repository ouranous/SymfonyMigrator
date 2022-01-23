<?php

namespace App\Controller\EspaceClient;

use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\WSEspaceAffelie;

/**
 * Class IndexController
 * @package App\Controller\EspaceClient
 * @Route("/espace-client")
 */
class IndexController extends AbstractController
{
    /**
     * @Route("/reservations", name="reservation_liste")
     */
    public function reservations(WSCMS $WSCMS, WSSejourHotel $sejourHotel): Response
    {
        return $this->render('FrontCommun/EspaceClient/Reservation/reservations.html.twig', [
            'listeHotel' => isset($WSCMS->Hotel()['Hotels']) ? $WSCMS->Hotel()['Hotels'] : [],
        ]);
    }

    /**
     * @Route("/ajax-load-book",name="ajax_load_book")
     */
    public function ajaxLoadBook(WSEspaceAffelie $WSEspaceAffelie, Request $request): Response
    {
        return new JsonResponse($WSEspaceAffelie->BookingList(json_decode(base64_decode($_GET['BookingList']), true)));

    }

    /**
     * @Route("/reservation/detail/{id}", name="reservation_detail")
     */
    public function detailsReservations($id, WSEspaceAffelie $WSEspaceAffelie): Response
    {
        $detailReservation = $WSEspaceAffelie->BookingDetails(["Booking" => $id]);

        return $this->render('FrontCommun/EspaceClient/Reservation/details-reservation.html.twig', [
            'BookingList' => isset($detailReservation['Booking']) ? $detailReservation['Booking'] : [],
        ]);
    }

    /**
     * @Route("/profile", name="mon_profile")
     */
    public function monProfile(): Response
    {
        return $this->render('FrontCommun/EspaceClient/mon-profile.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/collaborateurs", name="collaborateurs")
     */
    public function collaborateurs(): Response
    {
        return $this->render('FrontCommun/EspaceClient/collaborateurs.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/marge", name="marge")
     */
    public function margeVente(): Response
    {
        return $this->render('FrontCommun/EspaceClient/marge.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/facteurs", name="facteurs")
     */
    public function facteurs(WSEspaceAffelie $WSEspaceAffelie): Response
    {
        $params = ['Paginator' => [
            'Page' => 1,
            'CountPerPage' => 10
          ],
            'Filters' => [
                'Keyword' => ''
            ]];
        $factures=$WSEspaceAffelie->Factures($params);
        dd($factures);
        return new JsonResponse($factures);

    }

    /**
     * @Route("/reglements", name="reglements")
     */
    public function reglements(): Response
    {
        return $this->render('FrontCommun/EspaceClient/reglements.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/balance", name="balance")
     */
    public function balanceClient(): Response
    {
        return $this->render('FrontCommun/EspaceClient/balance.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/hotel", name="hotel")
     */
    public function listeHotel(): Response
    {
        return $this->render('FrontCommun/EspaceClient/hotel.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/circuits", name="circuits")
     */
    public function circuits(): Response
    {
        return $this->render('FrontCommun/EspaceClient/circuits.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/billetterie", name="billetterie")
     */
    public function billetterie(): Response
    {
        return $this->render('FrontCommun/EspaceClient/billetterie.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/voyage", name="voyage")
     */
    public function voyage(): Response
    {
        return $this->render('FrontCommun/EspaceClient/voyage.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/omra", name="voyage")
     */
    public function omra(): Response
    {
        return $this->render('FrontCommun/EspaceClient/omra.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/personnelles", name="personnelles")
     */
    public function personnelles(): Response
    {
        return $this->render('FrontCommun/EspaceClient/utilisateurs.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    /**
     * @Route("/etablissement", name="etablissement")
     */
    public function profil(): Response
    {
        return $this->render('FrontCommun/EspaceClient/company-profile.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
}
