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

    private $typeVoyages = array(
        1 => 'Liste Voyages Organisés',
        2 => 'Liste voyages à la carte',
        3 => 'Liste circuits en tunisie organisés',
        4 => 'Liste circuits en tunisie  à la carte',
        5 => 'Liste croisières',
        6 => 'Liste Omra',
        7 => 'Liste Omra À La Carte',
    );

    public function listvoyages(WSVoyagesOrganise $voyagesOrganise,$type,$themes): Response

    {

        $params=array(
            "type"=>$type,
            "themes"=>$themes
        );
        $listeVoyages=$voyagesOrganise->getListe($params);
        $_voyages=array();
        $voyages=array();
        foreach ($listeVoyages['Resultat'] as $voyage){
            if ($voyage['type'] == 1)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_voyageorganise_details';
                $voyages[]=$_voyages;
            }
            if ($voyage['type'] == 2)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_voyagecarte_details';
                $voyages[]=$_voyages;
            }
            if ($voyage['type'] == 3)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_circuitorganise_details';
                $voyages[]=$_voyages;
            }
            if ($voyage['type'] == 4)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_circuitcarte_details';
                $voyages[]=$_voyages;
            }
            if ($voyage['type'] == 5)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_croisieres_details';
                $voyages[]=$_voyages;
            }
            if ($voyage['type'] == 6)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_omraorganise_details';
                $voyages[]=$_voyages;
            }
            if ($voyage['type'] == 7)
            {
                $_voyages=$voyage;
                $_voyages['route']='front_omracarte_details';
                $voyages[]=$_voyages;
            }




        }
//dump($voyages).die;
        return $this->render('VoyagesOrganise/listvoyages.html.twig',[
            'voyages'=>$voyages,
            'filtre'=>$listeVoyages['filtre'],
            'total'=>$listeVoyages['CountResults'],
            'title'        => ($type == 1 )  ? 'Liste voyages organisés' : $this->typeVoyages[$type] ,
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
