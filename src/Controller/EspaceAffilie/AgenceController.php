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
        $etablissment = $affilie->ProfileAgence()['ProfileAgence'];

        if ($request->isMethod('POST')) {
            $file = $request->files->get('image');
            $path = str_replace('uploads/B2B/', '', $etablissment['logo']);
            if (isset($file))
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
            if (!isset($agence['Error'])) {
                if (isset($file))
                    $file->move($uploadRootDir, $path);
                $this->addFlash('success', 'Opération terminé avec succès');
            } else
                $this->addFlash('danger', $agence['Error']);

            return $this->redirectToRoute('espace_agence_profile');
        }
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/AgenceSHT/agence.html.twig'), [
            'etablissment' => $etablissment
        ]);
    }

    /**
     * @Route("/validation-amicale/{id}/{code}" , name="validation_amicale")
     */
    public function validationAmicale(WSEspaceAffilie $affilie, $id,$code)
    {
        $affilie->validationAmicale(['id'=>$id,'code'=>$code]);
        switch ($code){
            case 'SHT':
                $route_detail='espace_affilie_reservations_detail';
                break;
        }
        return $this->redirectToRoute($route_detail,['id'=>$id]);
    }

    /**
     * @Route("/utlisateurs/{id}",defaults={"id": null} , name="espace_agence_utilisateurs")
     */
    public function utlisateurs(Request $request, WSEspaceAffilie $affilie, $id)
    {
        $user = null;
        if (!is_null($id)) {
            $params = ['ClientId' => $id];
            $user = $affilie->Utilisateurs($params)['clients'][0];
        }

        if ($request->isMethod('POST')) {
            if (isset($_POST['responsable']))
                $responsable = true;
            else
                $responsable = false;
            if (!is_null($user)) {
                //dd($_POST);
                $params = [
                    'nomPrenom' => $_POST['nomPrenom'],
                    'tel1' => $_POST['tel1'],
                    'tel2' => $_POST['tel2'],
                    'responsable' => $responsable,
                    'id' => $user['id'],
                    'adresse' => $_POST['adresse'],


                ];
            } else {
                $params = [
                    'nomPrenom' => $_POST['nomPrenom'],

                    'tel1' => $_POST['tel1'],
                    'tel2' => $_POST['tel2'],
                    'responsable' => $responsable,
                    'user' => [
                        'email' => $_POST['email'],
                        'username' => $_POST['username'],
                        'password' => $_POST['password'],
                        'confirmationToken' => $_POST['confirmpassword'],
                    ],
                    'adresse' => $_POST['adresse'],


                ];
            }


            $result = $affilie->personnelle($params);
            if (isset($result['Error']))
                $this->addFlash('danger', $result['Error']);
            else
                $this->addFlash('success', 'Opération terminé avec succès');
            return $this->redirectToRoute('espace_agence_utilisateurs');
        }
        $utlisateurs=$affilie->Utilisateurs([]);
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Utilisateurs/utilisateurs.html.twig'), [
            'utlisateurs' => isset($utlisateurs['clients']) ? $utlisateurs['clients'] : [],
            'user' => $user ? $user : null
        ]);
    }


}
