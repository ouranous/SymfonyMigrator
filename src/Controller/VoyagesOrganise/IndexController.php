<?php

namespace App\Controller\VoyagesOrganise;

use App\Service\Generale;
use App\Service\WSVoyagesOrganise;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;


class IndexController extends AbstractController
{


    public function listvoyages(WSVoyagesOrganise $voyagesOrganise,$type,$themes): Response

    {

        $listeVoyages=$voyagesOrganise->getListe($type,$themes);
        $voyages=array();
        /*foreach ($listeVoyages['Resultat'] as $voyage){
            if($voyage['type'] == 1)
                $voyages['route']='front_voyageorganise_details';

            elseif ($voyage['type'] == 2)
                $voyages['route']='front_voyagecarte_details';

            elseif ($voyage['type'] == 3)
                $voyages['route']='front_circuitorganise_details';

            elseif ($voyage['type'] == 4)
                $voyages['route']='front_circuitcarte_details';

            elseif ($voyage['type'] == 5)
                $voyages['route']='front_circuitcarte_details';

            elseif ($voyage['type'] == 5)
                $voyages['route']='front_croisieres_details';

            elseif ($voyage['type'] == 6)
                $voyages['route']='front_omraorganise_details';

            elseif ($voyage['type'] == 7)
                $voyages['route']='front_omracarte_details';
        }
        $voyages[]=$voyages;
dump($voyages).die;*/
        return $this->render('VoyagesOrganise/listvoyages.html.twig',[
            'voyages'=>$listeVoyages['Resultat'],
            'filtre'=>$listeVoyages['filtre'],
            'total'=>$listeVoyages['CountResults'],
            'title'=>"voyages organisés"
        ]);
    }




    public function detailsVoyages($slug,WSVoyagesOrganise $voyagesOrganise): Response
    {
        $detailsVoyages=$voyagesOrganise->getDetails(['slug'=>$slug]);
        // dump($detailsVoyages).die;
        return $this->render('VoyagesOrganise/details/details.html.twig',
            [
                'details'=>$detailsVoyages['Resultat'],
            ]);
    }


    /**
     * @Route("/reservation/{slug}/{pack}",  name="reservation")
     */
    public function reservationVoyages($slug,$pack): Response
    {

        return $this->render('VoyagesOrganise/reservation.html.twig');
    }



}
