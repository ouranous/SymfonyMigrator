<?php

namespace App\Controller\EspaceClient;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class IndexController
 * @package App\Controller\EspaceClient
 * @Route("/espace-client")
 */
class IndexController extends AbstractController
{
    /**
     * @Route("/", name="EspaceClient")
     */
    public function espaceClient(): Response
    {
        return $this->render('FrontCommun/EspaceClient/index.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/profile", name="mon_profile")
     */
    public function monProfile(): Response
    {
        return $this->render('FrontCommun/EspaceClient/mon-profile.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/collaborateurs", name="collaborateurs")
     */
    public function collaborateurs(): Response
    {
        return $this->render('FrontCommun/EspaceClient/collaborateurs.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/marge", name="marge")
     */
    public function margeVente(): Response
    {
        return $this->render('FrontCommun/EspaceClient/marge.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/facteurs", name="facteurs")
     */
    public function facteurs(): Response
    {
        return $this->render('FrontCommun/EspaceClient/facteurs.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/reglements", name="reglements")
     */
    public function reglements(): Response
    {
        return $this->render('FrontCommun/EspaceClient/reglements.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/balance", name="balance")
     */
    public function balanceClient(): Response
    {
        return $this->render('FrontCommun/EspaceClient/balance.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/hotel", name="hotel")
     */
    public function listeHotel(): Response
    {
        return $this->render('FrontCommun/EspaceClient/hotel.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/circuits", name="circuits")
     */
    public function circuits(): Response
    {
        return $this->render('FrontCommun/EspaceClient/circuits.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/billetterie", name="billetterie")
     */
    public function billetterie(): Response
    {
        return $this->render('FrontCommun/EspaceClient/billetterie.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/voyage", name="voyage")
     */
    public function voyage(): Response
    {
        return $this->render('FrontCommun/EspaceClient/voyage.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
    /**
     * @Route("/omra", name="voyage")
     */
    public function omra(): Response
    {
        return $this->render('FrontCommun/EspaceClient/omra.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

}
