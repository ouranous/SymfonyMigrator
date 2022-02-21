<?php

namespace App\Controller\EspaceAffilie;

use App\Service\Generale;
use App\Service\WSEspaceAffilie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/espace-agence")
 */
class AgenceController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/profile" , name="espace_agence_profile")
     */
    public function profile(Request $request, WSEspaceAffilie $affilie)
    {

        if ($request->isMethod('POST')) {
            $file = $request->files->get('image');
            $path = sha1(uniqid(mt_rand(), TRUE)) . '.' . $file->guessExtension();
            $agence = $affilie->ProfileAgence()['ProfileAgence'];
            $uploadRootDir = $agence['uploadRootDir'];
            $amicale = [
                'amicale' => [
                    'libelle' => $_POST['libelle'],
                    'tel' => $_POST['tel'],
                    'fax' => $_POST['fax'],
                    'email' => $_POST['email'],
                    'matriculeFiscale' => $_POST['matriculeFiscale'],
                    'registreCommercie' => $_POST['registreCommercie'],
                    'adresse' => $_POST['adresse'],
                    'path' => $path
                ]
            ];
            $agence = $affilie->ProfileAgence($amicale);
            if (!isset($agence['Error']))
                $file->move($uploadRootDir, $path);
        }
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/AgenceSHT/agence.html.twig'), [
            'etablissment' => $affilie->ProfileAgence()['ProfileAgence']
        ]);
    }

    /**
     * @Route("/utlisateurs/{id}",defaults={"id": null})
     */
    public function utlisateurs(Request $request, WSEspaceAffilie $affilie, $id)
    {
        $user = null;
        if (!is_null($id)) {
            $params = ['ClientId' => $id];
            $user = $affilie->Utilisateurs($params)['clients'][0];
        }

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Utilisateurs/utilisateurs.html.twig'), [
            'utlisateurs' => isset($affilie->Utilisateurs([])['clients']) ? $affilie->Utilisateurs([])['clients'] : [],
            'user' => $user ? $user : null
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


    /**
     * @Route("/personnelles", name="personnelles")
     */
    public function personnelles(): Response
    {
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/utilisateurs.html.twig', [
            'controller_name' => 'IndexController',
        ]));
    }

    /**
     * @Route("/etablissement", name="etablissement")
     */
    public function profil(): Response
    {
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/company-profile.html.twig', [
            'controller_name' => 'IndexController',
        ]));
    }

}
