<?php
namespace App\Command;

use Symfony\Bundle\FrameworkBundle\Command\ContainerAwareCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class OpcacheClearCommand extends ContainerAwareCommand
{
    protected function configure()
    {
        $this->setDescription('Clear opcache cache')
            ->setName('opcache:clear')
            ->addOption('base-url', null, InputOption::VALUE_REQUIRED, 'Url for clear opcode cache');
    }
    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $webDir     =$this->getContainer()->get('kernel')->getRootDir() . '/../web' ;
        $baseUrl=file_get_contents($webDir."/uploads/base_url.txt");
        $filename = 'opcache.php';
        $file = $webDir.'/'.$filename;

        $url = sprintf('%s/%s', $baseUrl, $filename);
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL             => $url,
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_FAILONERROR     => true,
            CURLOPT_HEADER          => false,
            CURLOPT_SSL_VERIFYPEER  => false,
            CURLOPT_SSL_VERIFYHOST  => false
        ));
        $result = curl_exec($ch);
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            $output->writeln(sprintf('Curl error reading "%s": %s', $url, $error));
            return ;
//            throw new \RuntimeException(sprintf('Curl error reading "%s": %s', $url, $error));
        }
        curl_close($ch);
        $result = json_decode($result, true);
        if (! $result) {
            throw new \RuntimeException(sprintf('The response did not return valid json: %s', $result));
        }
        if($result['success']) {
            $output->writeln($result['message']);
        } else {
            throw new \RuntimeException($result['message']);
        }
    }
}