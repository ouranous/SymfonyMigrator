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
    public function reservations(WSCMS $WSCMS, WSEspaceAffilie $affilie, Request $request): Response
    {
        if (isset($_GET['request']))
            return new JsonResponse($affilie->Reservations(json_decode(base64_decode($_GET['request']), true)));

        return $this->render('EspaceAffilie/ReservationSHT/reservations.html.twig', [
            'hotels' => $WSCMS->Hotel()['Hotels'],
        ]);
    }

    /**
     * @Route("/agance")
     */
    public function agence(Request $request, WSEspaceAffilie $affilie)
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
        return $this->render('EspaceAffilie/AgenceSHT/agence.html.twig', [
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

        return $this->render('EspaceAffilie/Utilisateurs/utilisateurs.html.twig', [
            'utlisateurs' => isset($affilie->Utilisateurs([])['clients']) ? $affilie->Utilisateurs([])['clients'] : [],
            'user' => $user ? $user : null
        ]);
    }
}
