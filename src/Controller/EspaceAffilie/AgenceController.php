<?php

namespace App\Controller\EspaceAffilie;

use App\Entity\User;
use App\Service\Generale;
use App\Service\WSEspaceAffilie;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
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
        $session = $this->get('session');
        if ($request->isMethod('POST')) {
            $file = $request->files->get('image');
            $amicale = [
                'amicale' => [
                    'libelle' => isset($_POST['libelle']) ? $_POST['libelle'] : $etablissment['libelle'],
                    'tel' => $_POST['tel'],
                    'fax' => $_POST['fax'],
                    'email' => $_POST['email'],
                    'matriculeFiscale' =>isset( $_POST['matriculeFiscale']) ?  $_POST['matriculeFiscale'] : $etablissment['matriculeFiscale'],
                    'registreCommercie' => isset($_POST['registreCommercie']) ? $_POST['registreCommercie'] : $etablissment['registreCommercie'],
                    'adresse' => isset($_POST['adresse']) ? $_POST['adresse'] : $etablissment['adresse'],
                ]
            ];

            $amicale['amicale']['file'] = null;
            if (isset($file))
                $amicale['amicale']['file'] = json_encode([
                    'base64' => base64_encode(file_get_contents($file->getPathName())),
                    'originalName' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mimeType' => $file->getMimeType()
                ]);

            $agence = $affilie->ProfileAgence($amicale);
            if (!isset($agence['Error'])) {
                $client = $session->get('client');
                $client['amicale']['path'] = $agence['ProfileAgence']['path'];

                $configAmicale = [];
                if (file_exists('cache-webservices/configAmicale.php'))
                    $configAmicale = include 'cache-webservices/configAmicale.php';
                $configAmicale[$client['amicale']['id']]['showSolde'] = !isset($_POST['masquer-credit']);
                file_put_contents('cache-webservices/configAmicale.php', '<?php return ' . var_export($configAmicale, true) . ';');

                $session->set('client', $client);
                $this->addFlash('success', 'Opération terminé avec succès');
            } else
                $this->addFlash('danger', $agence['Error']);

            return $this->redirectToRoute('espace_agence_profile');
        }
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Agence/agence.html.twig'), [
            'etablissment' => $etablissment
        ]);
    }

    /**
     * @Route("/validation-amicale/{id}/{code}/{archive}" , name="validation_amicale" , defaults={"archive":0})
     * @Route("/archive/validation-amicale/{id}/{code}/{archive}" , name="validation_amicale_archive" , defaults={"archive":1})
     */
    public function validationAmicale(WSEspaceAffilie $affilie, $id, $code, $archive)
    {
        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;
        $affilie->validationAmicale(['id' => $id, 'code' => $code], $endpoint);
        switch ($code) {
            case 'SHT':
                $route_detail = 'espace_affilie_reservation_detail' . ($archive ? '_archive' : '');
                break;
            case 'VO':
                $route_detail = 'espace_affilie_reservation_detail_voyageorganise';
        }
        return $this->redirectToRoute($route_detail, ['id' => $id]);
    }

    /**
     * @Route("/utlisateurs/{id}",defaults={"id": null} , name="espace_agence_utilisateurs")
     */
    public function utlisateurs(Request $request, WSEspaceAffilie $affilie, $id, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher)
    {
        $user = null;
        $_user = null;
        if (!is_null($id)) {
            $params = ['ClientId' => $id];
            $user = $affilie->Utilisateurs($params)['clients'][0];
            $_user = $em->getRepository(User::class)->findOneBy(['userId' => $user['user']['id']]);
        }

        if ($request->isMethod('POST')) {
            if (isset($_POST['responsable']) && $_POST['responsable'])
                $responsable = true;
            else
                $responsable = false;

            if (!is_null($user)) {
                $params = [
                    'nomPrenom' => $_POST['nomPrenom'],
                    'tel1' => $_POST['tel1'],
                    'tel2' => $_POST['tel2'],
                    'responsable' => $responsable,
                    'id' => $user['id'],
                    'adresse' => $_POST['adresse'],
                    'email' => $_POST['email'],
                ];
            } else {
                $params = [
                    'nomPrenom' => $_POST['nomPrenom'],
                    'email' => $_POST['email'],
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
            elseif (isset($result['Erreur']))
                $this->addFlash('danger', $result['Erreur']);
            else {
                if (isset($_POST['roles'])) {
                    if (!$_user) {
                        $_user = new User();
                        $em->persist($_user);
                        $_user
                            ->setUserId($result['user']['id'])
                            ->setNomPrenom($_POST['nomPrenom'])
                            ->setEmail($_POST['email'])
                            ->setUsername($_POST['username'])
                            ->setPassword($passwordHasher->hashPassword($_user, $_POST['password']))
                            ->setIsVerified(true)
                            ->setDomaineBack($this->get('session')->get('DOMAINE_BACK', 'DOMAINE_BACK'));
                    }
                    $_user->setRoles($_POST['roles']);
                    $em->flush();
                }

                $this->addFlash('success', 'Opération terminé avec succès');
            }
            return $this->redirectToRoute('espace_agence_utilisateurs');
        }
        $utlisateurs = $affilie->Utilisateurs([]);

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Utilisateurs/utilisateurs.html.twig'), [
            'utlisateurs' => isset($utlisateurs['clients']) ? $utlisateurs['clients'] : [],
            'user' => $user ? $user : null,
            'roles' => $_user ? $_user->getRoles() : []
        ]);
    }

    /**
     * @Route("/changeEtatUtilisateur/{id}" , name="espace_agence_change_etat_utilisateur")
     */
    public function changeEtatUtilisateur(Request $request, WSEspaceAffilie $affilie, $id)
    {
        // dd($id);
        $params = ['ClientId' => $id];
        $etat = $affilie->ChangeEtatUtilisateur($params);
        //dd($etat);

        if ($etat) {
            $data = "<span  class='label label-danger'>désactivé </span>";
        } else {
            $data = "<span  class='label label-success'>activé </span>";
        }
        return new Response($data);

    }

    /**
     * @Route("/marges" , name="espace_agence_marges")
     */
    public function marges(Request $request, WSEspaceAffilie $affilie, Session $session)
    {
        $client = $session->get('client');
        $form = $this->createFormBuilder($client['amicale']['marges'])
            ->add('margeSHT', IntegerType::class, ['required' => false])
            ->add('margePourSHT', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeB', IntegerType::class, ['required' => false])
            ->add('margePourB', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeBE', IntegerType::class, ['required' => false])
            ->add('margePourBE', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeM', IntegerType::class, ['required' => false])
            ->add('margePourM', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margePR', IntegerType::class, ['required' => false])
            ->add('margePourPR', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeRB', IntegerType::class, ['required' => false])
            ->add('margePourRB', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeT', IntegerType::class, ['required' => false])
            ->add('margePourT', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeVO', IntegerType::class, ['required' => false])
            ->add('margePourVO', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeDIV', IntegerType::class, ['required' => false])
            ->add('margePourDIV', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeSHE', IntegerType::class, ['required' => false])
            ->add('margePourSHE', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeMICE', IntegerType::class, ['required' => false])
            ->add('margePourMICE', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeBVol', IntegerType::class, ['required' => false])
            ->add('margePourBVol', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeBTrain', IntegerType::class, ['required' => false])
            ->add('margePourBTrain', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeBBus', IntegerType::class, ['required' => false])
            ->add('margePourBBus', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->add('margeLV', IntegerType::class, ['required' => false])
            ->add('margePourLV', CheckboxType::class, array(
                'label' => "En %",
                'required' => false
            ))
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $marges = $affilie->Marges($form->getData());
            $client['amicale']['marges'] = $marges['Marges'];
            $session->set('client', $client);
            $this->addFlash('success', 'Opération terminé avec succès');

            return $this->redirectToRoute('espace_agence_marges');
        }
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/Agence/marges.html.twig'), [
            'form' => $form->createView()
        ]);
    }
}
