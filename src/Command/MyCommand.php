<?php

namespace App\Command;

use Back\AdministrationBundle\Entity\Amicale;
use Back\AdministrationBundle\Entity\Produit;
use Back\BilletterieMaritimeBundle\Entity\MaritimeReservation;
use Back\CommercialBundle\Entity\Facture;
use Back\CommercialBundle\Entity\Piece;
use Back\CommercialBundle\Entity\Reglement;
use Back\HotelTunisieBundle\Entity\Hotel;
use Back\HotelTunisieNewBundle\Entity\HotelChambre;
use Back\HotelTunisieNewBundle\Entity\Saison;
use Back\UserBundle\Entity\Fournisseur;
use Symfony\Bundle\FrameworkBundle\Command\ContainerAwareCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

class MyCommand extends ContainerAwareCommand
{
    protected function configure()
    {
        $this
            // the name of the command (the part after "app/console")
            ->setName('mecmd')
            // the short description shown while running "php app/console list"
            ->setDescription('Me CMD')
            // the full command description shown when running the command with
            // the "--help" option
            ->setHelp('This command allows you to Update DB...')
            ->setDefinition(
                new InputDefinition([
                    new InputOption('foo', 'f'),
                    new InputOption('bar', 'b', InputOption::VALUE_REQUIRED),
                    new InputOption('cat', 'c', InputOption::VALUE_OPTIONAL),
                    new InputArgument('arg', InputArgument::OPTIONAL),
                ]));
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln('Begin update');
        $em = $this->getContainer()->get('doctrine.orm.entity_manager');
        $exp = $em->getExpressionBuilder();

        shell_exec("");
        $output->write('update entity Facture.');
    }
}