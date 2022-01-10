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
}
