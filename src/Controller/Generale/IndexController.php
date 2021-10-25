<?php

namespace App\Controller\Generale;

use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class IndexController extends AbstractController
{
    /**
     * @Route("/", name="accueil")
     */
    public function accueil(): Response
    {
        $twig_accueil = 'FrontCommun/accueil.html.twig';
        if (file_exists($this->getParameter('kernel.project_dir') . '/../templates/accueil.html.twig'))
            $twig_accueil = 'accueil.html.twig';
        return $this->render($twig_accueil, [

        ]);
    }
}