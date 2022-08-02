<?php

namespace App\Controller;

use App\Service\WSAuth;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

class SecurityController extends AbstractController
{
    /**
     * @Route("/logout", name="app_logout", methods={"GET"})
     */
    public function logout(): void
    {
        // controller can be blank: it will never be called!
        throw new \Exception('Don\'t forget to activate logout in security.yaml');
    }

    /**
     * @Route("/change-password", name="app_change_password")
     */
    public function changePassword(WSAuth $auth)
    {
        $res = $auth->changePassword([
            "current_password" => "adminostravel202",
            "plainPassword" =>[
                "first" => "adminostravel2019",
                "second" => "adminostravel2019"
            ]
        ],$this->getUser()->getUserId(),$this->getUser()->getUserIdentifier());
        dd($res);
    }
}