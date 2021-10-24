<?php

namespace App\Controller\VoyagesOrganise;

use App\Service\Generale;
use App\Service\WSVoyagesOrganise;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/list-voyages")
 */
class IndexController extends AbstractController
{
    /**
     * @Route("/organise",  name="test-voyages")
     */
    public function searchVoyages(Request $request): Response
    {
        return $this->render('VoyagesOrganise/listvoyages.html.twig');
    }

    /**
     * @Route("/organise",  name="test-voyages")
     */
    public function listvoyages(WSVoyagesOrganise $voyagesOrganise): Response

    {

        $listeVoyages=$voyagesOrganise->getListe();
        $voyages=array();
        foreach ($listeVoyages['Resultat'] as $voyage){
            if($voyage['type'] == 1 or $voyage['type'] == 5)
                $voyages[]=$voyage;

        }

        return $this->render('VoyagesOrganise/listvoyages.html.twig',[
            'voyages'=>$voyages,
            'filtre'=>$listeVoyages['filtre'],
            'total'=>$listeVoyages['CountResults'],
            'title'=>"voyages organisés"
        ]);
    }

    /**
     * @Route("/circuits", name="test-circuits")
     */
    public function listCircuits(WSVoyagesOrganise $voyagesOrganise): Response

    {
        $listeCircuits=$voyagesOrganise->getListe();
        $circuits=array();

        foreach ($listeCircuits['Resultat'] as $circuit){
            if($circuit['type'] == 3 or $circuit['type'] == 4)
                $circuits[]=$circuit;

        }
        $count= count($circuits);
        return $this->render('VoyagesOrganise/listvoyages.html.twig',[
            'voyages'=>$circuits,
            'filtre'=>$listeCircuits['filtre'],
            'total'=>$count,
            'title'=>"circuits en tunisie"
        ]);
    }

    /**
     * @Route("/details/{slug}",  name="details_voyages")
     */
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
