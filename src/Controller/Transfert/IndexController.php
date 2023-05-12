<?php

namespace App\Controller\Transfert;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use App\Service\WSTransfert;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @Route("/transfert")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service, WSCMS $cms)
    {
        $this->service = $service;
        $this->cms = $cms;
    }

    /**
     * @Route("/ajax-availability",
     *     name="transfert_ajax_availability")
     */
    public function availabilityCar(WSTransfert $transfert): Response
    {
        return new JsonResponse($transfert->CarsSearch(json_decode(base64_decode($_GET['TransfertSearch']), true)));
    }

    /**
     * @Route("/tarif-dispo",
     *     options={"expose"=true},
     *     name="transfert_tarif_dispo")
     */
    public function tarifDispo(Trail $trail, Session $session, Request $request): Response
    {
        $Request = json_decode(base64_decode($_POST['BookingCreation']), true);

        return $this->render($this->service->checkCustomTemplate('Transfert/tarif-dispo.html.twig'), []);
    }


    /**
     * @Route("/{id_depart}-{depart}/{id_arriver}-{arriver}/{pickup_datetime}/{passagers}/{bagage}",
     *     options={"expose"=true},
     *     name="transfert_availability",
     *     defaults={"pickup_datetime":"now","passagers":1,"bagage":0})
     */
    public function searchCar(): Response
    {
        return $this->render($this->service->checkCustomTemplate('Transfert/availability/availability.html.twig'), [

        ]);
    }
}
