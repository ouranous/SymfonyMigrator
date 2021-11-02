<?php
/**
 * Created by PhpStorm.
 * User: MohamedAli
 * Date: 21/04/2020
 * Time: 06:38
 */

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;


class Generale
{
    private $em;
    private $container;

    /**
     * GeneraleExtension constructor.
     * @param $em
     * @param $container
     */
    public function __construct(EntityManagerInterface $em, ContainerInterface $container)
    {
        $this->em = $em;
        $this->container = $container;
    }

    public function saveTiming($operation, $step = "begin")
    {
        $session = $this->container->get('session');
        $timing = $session->get('timing', []);
        $timing[$operation][$step] = microtime(true);
        $session->set('timing', $timing);
    }

    public function getTiming($operation)
    {
        try {
            if (is_array($operation))
                return (int)number_format($operation['end'] - $operation['begin'], 3, '', '') . " ms";

            $session = $this->container->get('session');
            $timing = $session->get('timing', []);
            if (isset($timing[$operation]))
                return (int)number_format($timing[$operation]['end'] - $timing[$operation]['begin'], 3, '', '') . " ms";
        } catch (\Exception $exception) {
            return "";
        }
    }
}