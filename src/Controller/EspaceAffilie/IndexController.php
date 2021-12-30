<?php

namespace App\Controller\EspaceAffilie;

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
    /**
     * @Route("/reservations", name="espace_affilie_reservations")
     */
    public function reservations(WSCMS $WSCMS,WSEspaceAffilie $affilie,Request $request): Response
    {

        if(isset($_GET['request'])){
            $g=$affilie->Reservations(json_decode(base64_decode($_GET['request']), true));
            dump($g).die;
            return new JsonResponse($affilie->Reservations(json_decode(base64_decode($_GET['request']), true)));

        }

        return $this->render('EspaceAffilie/ReservationSHT/reservations.html.twig', [
            'listeHotel' => isset($WSCMS->Hotel()['Hotels'])?$WSCMS->Hotel()['Hotels']:[] ,
        ]);
    }
}
