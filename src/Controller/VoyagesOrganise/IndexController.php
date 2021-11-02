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

    public function listvoyages($type): Response
    {
        return $this->render('VoyagesOrganise/listvoyages.html.twig', [
            'title' => $this->typeVoyages[$type],
            'type' => $type,
        ]);

    }


    public function jsonVoyages($type, WSVoyagesOrganise $voyagesOrganise)
    {
        $params = array(
            "type" => $type,
        );
        $listeVoyages = $voyagesOrganise->getListe($params);
        $voyages = array();
        foreach ($listeVoyages['Resultat'] as $voyage) {
            if ($voyage['type'] == 1) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_voyageorganise_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }
            if ($voyage['type'] == 2) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_voyagecarte_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }
            if ($voyage['type'] == 3) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_circuitorganise_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }
            if ($voyage['type'] == 4) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_circuitcarte_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }
            if ($voyage['type'] == 5) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_croisieres_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }
            if ($voyage['type'] == 6) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_omraorganise_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }
            if ($voyage['type'] == 7) {
                $_voyages = $voyage;
                $_voyages['route'] = $this->get('router')->generate('front_omracarte_details', array('slug' => $voyage['slug']));
                $voyages['Voyage'][] = $_voyages;
            }

        }
        $voyages['filtre']=$listeVoyages['filtre'];
        return new JsonResponse($voyages);
    }

    public function detailsVoyages($slug, WSVoyagesOrganise $voyagesOrganise): Response
    {
        $detailsVoyages = $voyagesOrganise->getDetails(['slug' => $slug]);
         //dump($detailsVoyages).die;

        if(isset($detailsVoyages['Resultat'])){
            $detailsVoyages=$detailsVoyages['Resultat'];
            return $this->render('VoyagesOrganise/details/details.html.twig',
                [
                    'details' => $detailsVoyages,
                ]);
        }


        else{
            return $this->render('bundles/TwigBundle/Exception/error500.html.twig');
        }



    }


    /**
     * @Route("/reservation/{slug}/{pack}/{periode}",  name="reservation")
     */
    public function reservationVoyages($slug,$pack,$periode,WSVoyagesOrganise $voyagesOrganise): Response
    {
        $detailsVoyages=$voyagesOrganise->getDetails(['slug'=>$slug]);
        $_pack=array();
        $_periode=array();
        $periodes=$detailsVoyages['Resultat']['PERIODES'];

        foreach ($periodes as $periode){
            foreach ($periode['PACKS'] as $pck){

                if($pck['id']== $pack){
                    $_pack =$pck;
                    $_periode=$periode;
                }

            }
        }
       // dump($_periode).die;

        return $this->render('VoyagesOrganise/reservation.html.twig',
            [
                'details'=>$detailsVoyages['Resultat'],
                'packs'=>$_pack,
                'periode'=>$_periode,



            ]);
    }


    /**
     * @Route("/confirmation/{slug}",  name="confirmation")
     */
    public function saveReservation($slug,WSVoyagesOrganise $voyagesOrganise): Response
    {
       // $req='{ "login": "nguser", "pwd": "AvEhrK#2TFKtxqotnZJs", "pack": "243", "data": { "idPack": "243", "idClient": "", "chambresingle": "1", "single_nom_1_1": "aaaaaa", "single_passport_1_1": "", "single_age_1_1": "adulte", "chambredouble": "", "double_nom_1_1": "", "double_passport_1_1": "", "double_passport_1_2": "", "double_age_1_1": "", "double_nom_1_2": "", "double_age_1_2": "", "chambretriple": "", "triple_nom_1_1": "", "triple_age_1_1": "", "triple_passport_1_1": "", "chambrequadruple": "", "quadruple_nom_1_1": "", "quadruple_age_1_1": "", "quadruple_passport_1_1": "", "frai52": true, "form": { "client": { "nomPrenom": "", "email": "", "tel1": "", "adresse": "" } } } }';
       // $req=json_decode($req,true);
        //dd($_POST,$req);
        $res= $voyagesOrganise -> saveReservation($_POST);
       // dd($res['Resultat']['id']);
        $id=$res['Resultat']['id'];
        //dd($id);


        return $this->render('VoyagesOrganise/succes.html.twig',
            [
                'succes'=>$res,
                'detailreservation'=>$_POST,
            ]
            );

    }






}
