<?php


namespace App\Controller\Task;


use App\Service\Generale;
use App\Service\WSTask;
use App\Twig\Extension\GeneraleExtension;
use phpDocumentor\Reflection\File;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/ticket')]
class IndexController extends AbstractController
{
    public function __construct(private readonly Generale $service, WSTask $WSTask)
    {
        $this->WSTask = $WSTask;
    }

    #[Route(path: '/liste/{page}/{priority}/{type}/{etat}/{assignedTo}/{createdBy}/{libelle}/{dateDebut}/{dateFin}/{sort}/{direction}', options: ['expose' => true], name: 'ticket_liste', defaults: ['page' => 1, 'priority' => 'all', 'type' => 'all', 'etat' => 'all', 'assignedTo' => 'all', 'createdBy' => 'all', 'libelle' => 'all', 'dateDebut' => '_', 'dateFin' => '_', 'sort' => 't.id', 'direction' => 'desc'])]
    public function listeTicket($page, $priority, $type, $etat, $assignedTo, $createdBy, $libelle, $dateDebut, $dateFin, $sort, $direction, Session $session, WSTask $wstask, Request $request): Response
    {

        /*dd($params);*/
        if (!$this->service->hasModule('task')) {
            $this->addFlash('danger', 'Produit sans licence');
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        }


        if (isset($_GET['request'])) {

            $dataRequest = json_decode(base64_decode((string) $_GET['request']), true);

            $params = [
                "page" => $dataRequest['Page'] ?? $page,
                "priority" => $dataRequest['priority'] ?? $priority,
                "type" => $dataRequest['type'] ?? $type,
                "etat" => $dataRequest['etat'] ?? $etat,
                "assignedTo" => $dataRequest['assignedTo'] ?? $assignedTo,
                "createdBy" => $dataRequest['createdBy'] ?? $createdBy,
                "libelle" => $dataRequest['libelle'] ?? $libelle,
                "dateDebut" => $dataRequest['dateDebut'] ?? $dateDebut,
                "dateFin" => $dataRequest['dateFin'] ?? $dateFin,
                "sort" => $dataRequest['sort'] ?? $sort,
                "direction" => $dataRequest['direction'] ?? $direction,
                /*"user" => $this->get('session')->get('client')['nomPrenom'],*/
                "user" => 'all',
                "CountPerPage" => $dataRequest['CountPerPage'] ?? 10,
            ];

            return new JsonResponse($wstask->getListTask($params));
        }

        /* dd($Tasks);*/

        return $this->render($this->service->checkCustomTemplate('Task/listtask.html.twig'), [/*"Tasks" => $Tasks['Tasks'],"params" => $params*/]);

    }


    #[Route(path: '/details-ticket/{id}', name: 'details_ticket')]
    public function detailsTicket($id, WSTask $wstask, Session $session, Request $request): Response
    {
        $detailTask = $wstask->getDetails($id);

        $commits = $wstask->listeCommitTask(['task' => $id]);

        /*dd($commits);*/

        /*dd($detailTask);*/
        if (isset($detailTask['Error'])) {
            $this->addFlash('danger', $detailTask['Error']);
            return $this->redirectToRoute('ticket_liste');
        }

        $form = $this->createFormBuilder()
            /*->add('description', TextareaType::class)*/
            ->add('description', TextareaType::class, ['attr' => ['rows' => '5']] )
            ->getForm();

        if ($request->isMethod('POST')) {

            $form->handleRequest($request);
            if ($form->isSubmitted() and $form->isValid()) {

                $data = $form->getData();

                $params = [
                    'task' => $id,
                    'description' => $data['description'],
                ];
             /*   dd($params);*/
                $result = $wstask->addCommitTask($params);

                /*dd($result);*/

                if ($result) {
                    $msg = "<span style='color:green'> Votre commentaire a été ajouté avec succès</span>";
                    $this->addFlash('success', $msg);
                } else {
                    $msg = '<span style="color:red">Echèc d\'ajout</span>';
                    $this->addFlash('danger', $msg);
                }

                return $this->redirectToRoute('details_ticket', ['id' => $id]);


            }


        }

        return $this->render($this->service->checkCustomTemplate('Task/detailsTask.html.twig'), [
            'form'=>$form->createView(),
            'commits'=>$commits['Resultat'],
            'details' => $detailTask['Resultat'] ?? [],
            'comm' => $detailTask['comm'] ?? []

        ]);
    }


    #[Route(path: '/ajout-ticket', name: 'ajout_ticket')]
    public function ajoutTicket(WSTask $wstask, Session $session, Request $request, GeneraleExtension $generaleExtension): Response
    {
        if (!is_null($this->get('session')->get('client')['amicale']['personnelles']))
            foreach ($this->get('session')->get('client')['amicale']['personnelles'] as $usr) {
                $tabUser[$usr['nomPrenom']] = $usr['user']['id'];
            }

        $form = $this->createFormBuilder()
            ->add('libelle', TextType::class)
            ->add('description', TextareaType::class, ['attr' => ['rows' => '10'],])
            ->add('priority', ChoiceType::class, [
                'required' => true,
                'choices' => [
                    "Basse" => 1,
                    "Moyenne" => 2,
                    "Haute" => 3
                ]
            ])
            ->add('type', ChoiceType::class, [
                    'required' => true,
                    'choices' => [
                        "Erreur bloquante" => 1,
                        "Erreur non bloquante" => 2,
                        "Amélioration" => 3,
                        "Commercial" => 4,
                    ]
                ])

         /*   ->add('etat', ChoiceType::class, array(
                'required' => true,
                'choices' => array(
                    "À faire" => 1,
                    "En cours" => 2,
                    "En attente" => 3,
                    "Annulée" => 4,
                    "Terminée" => 5
                ),
            ))*/
       /*     ->add('assignedTo', ChoiceType::class, array(
                'required' => false,
                'multiple' => true,
                'choices' => $tabUser,
                'attr'=>['title'=>'Choice','class'=>'selectpicker']
            ))*/
            ->getForm();


        if ($request->isMethod('POST')) {

            $form->handleRequest($request);

            if ($form->isSubmitted()) {

                $data = $form->getData();

                /*dd($data);*/

                $params = [
                    'libelle' => $data['libelle'],
                    'etat' => 3,
                    'type' => $data['type'],
                    'priority' => $data['priority'],
                   /* 'assignedTo' => $data['assignedTo'],*/
                    'description' => $data['description'],

                ];

                $result = $wstask->addTask($params);

                /*dd($result);*/

                if ($result) {
                    $msg = "<span style='color:green'> ticket ajoute avec succès !</span>";
                    $this->addFlash('success', $msg);
                } else {
                    $msg = '<span style="color:red">Echèc d\'ajout</span>';
                    $this->addFlash('danger', $msg);
                }

                return $this->redirectToRoute('ticket_liste');


          }


        }

        return $this->render($this->service->checkCustomTemplate('Task/newTask.html.twig'), [
            'form' => $form->createView(),
        ]);
    }
}