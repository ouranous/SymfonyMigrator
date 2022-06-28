<?php

namespace App\Controller\Billeterie;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

class IndexController extends AbstractController
{
    /**
     * @Route("/billet-train", name="billet_train")
     */
    public function accueil(): Response
    {
        return $this->render('FrontCommun/Billeterie/Train/billet-train.html.twig');
    }
}