<?php

namespace App\Controller\EspaceAffilie;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/espace-affilie")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/reservations", name="espace_affilie_reservations")
     */
    public function reservations(WSCMS $WSCMS, WSEspaceAffilie $affilie, Request $request): Response
    {
        if (isset($_GET['request']))
            return new JsonResponse($affilie->Reservations(json_decode(base64_decode($_GET['request']), true)));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationSHT/reservations.html.twig'), [
            'hotels' => $WSCMS->Hotel()['Hotels'],
        ]);
    }


    /**
     * @Route("/factures", name="factures")
     */
    public function facteurs(WSEspaceAffilie $WSEspaceAffelie): Response
    {
        $params = ['Paginator' => [
            'Page' => 1,
            'CountPerPage' => 10
        ],
            'Filters' => [
                'Keyword' => ''
            ]];
        $factures=$WSEspaceAffelie->Factures($params);
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/factures.html.twig',[
            'factures'=>$factures
        ]));
        //return new JsonResponse($factures);

    }

    /**
     * @Route("/reglements", name="reglements")
     */
    public function reglements(): Response
    {
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/reglements.html.twig', [
            'controller_name' => 'IndexController',
        ]));
    }

    /**
     * @Route("/balance", name="balance")
     */
    public function balanceClient(): Response
    {
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/balance.html.twig', [
            'controller_name' => 'IndexController',
        ]));
    }
}
