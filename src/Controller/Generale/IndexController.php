<?php

namespace App\Controller\Generale;

use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class IndexController extends AbstractController
{
    /**
     * @Route("/", name="accueil")
     */
    public function accueil(WSCMS $WSCMS,WSSejourHotel$hotel): Response
    {
        $twig_accueil = 'FrontCommun/accueil.html.twig';
        if (file_exists( '../templates/accueil.html.twig'))
            $twig_accueil = 'accueil.html.twig';
        return $this->render($twig_accueil, [
            'elements' => $WSCMS->Element()['Elements'] ,
            'sliders' =>$WSCMS->Slider()['Sliders'],
            'hotels'=>$hotel->PackTopVente()['PackTopVente'],
        ]);

    }

    /**
     * @Route("/reset-cache-webservices/{name}")
     */
    public function resetCacheWebServices($name): Response
    {
        if(file_exists("cache-webservices/{$name}.json"))
            unlink("cache-webservices/{$name}.json");

        return new Response(1);
    }
}