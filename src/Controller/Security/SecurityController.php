<?php

namespace App\Controller\Security;

use App\Service\Generale;
use App\Service\WSAuth;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class SecurityController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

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
    public function changePassword(WSAuth $auth, Request $request)
    {
        if ($request->isMethod('POST')) {
            $changePassword = $auth->changePassword($_POST, $this->getUser()->getUserId(), $this->getUser()->getUserIdentifier());
            if (isset($changePassword['Error']))
                $this->addFlash('danger', $changePassword['Error']);
            else {
                $this->addFlash('success', $changePassword);
                return $this->redirect('/');
            }
        }
        return $this->render($this->service->checkCustomTemplate('login/change-password/index.html.twig'));
    }

    /**
     * @Route("/reset-password", name="app_reset_password")
     */
    public function resetPassword(WSAuth $auth)
    {
        $this->addFlash('info',$auth->resetPassword($_POST));
        return $this->redirect($_SERVER['HTTP_REFERER']);
    }

    /**
     * @Route("/resetting/reset/{token}", name="app_confirm_reset_password")
     */
    public function confirmResetPassword($token,WSAuth $auth)
    {
        $confirmResetPassword = $auth->confirmResetPassword($token,$_POST);
        dd($confirmResetPassword);
        return $this->redirectToRoute("app_login");
    }


}