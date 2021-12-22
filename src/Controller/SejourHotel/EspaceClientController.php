<?php

namespace App\Controller\SejourHotel;

use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/espace-client")
 */
class EspaceClientController extends AbstractController
{
    /**
     * @Route("/ajax-load-book",name="ajax_load_book")
     */
    public function ajaxLoadBook(WSSejourHotel $sejourHotel,Request $request): Response
    {
        return new JsonResponse($sejourHotel->BookingList(json_decode(base64_decode($_GET['BookingList']), true)));

    }
}
