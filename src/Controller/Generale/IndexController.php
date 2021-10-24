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
        if (file_exists($this->get('kernel')->getProjectDir() . '/../template/accueil.html.twig'))
            $twig_accueil = 'accueil.html.twig';
        return $this->render($twig_accueil, [

        ]);
    }

    /**
     * @Route("/footer", name="footer")
     */
    public function footer(): Response
    {
        $twig_footer = 'FrontCommun/footer.html.twig';
        if (file_exists($this->get('kernel')->getProjectDir() . '/../template/footer.html.twig'))
            $twig_footer = 'footer.html.twig';
        return $this->render($twig_footer, [

        ]);
    }

    /**
     * @Route("/topbar", name="topbar")
     */
    public function topbar(): Response
    {
        $twig_topbar = 'FrontCommun/topbar.html.twig';
        if (file_exists($this->get('kernel')->getProjectDir() . '/../template/topbar.html.twig'))
            $twig_topbar = 'topbar.html.twig';
        return $this->render($twig_topbar, [

        ]);
    }

    /**
     * @Route("/header-mobile", name="header_mobile")
     */
    public function headerMobile(): Response
    {
        $twig_header_mobile = 'FrontCommun/header-mobile.html.twig';
        if (file_exists($this->get('kernel')->getProjectDir() . '/../template/header-mobile.html.twig'))
            $twig_header_mobile = 'header-mobile.html.twig';
        return $this->render($twig_header_mobile, [

        ]);
    }

    /**
     * @Route("/header", name="header")
     */
    public function header(): Response
    {
        $twig_header = 'FrontCommun/header.html.twig';
        if (file_exists($this->get('kernel')->getProjectDir() . '/../template/header.html.twig'))
            $twig_header = 'header.html.twig';
        return $this->render($twig_header, [

        ]);
    }
}