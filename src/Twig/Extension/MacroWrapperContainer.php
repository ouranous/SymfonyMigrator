<?php
namespace App\Twig\Extension;


class MacroWrapperContainer {
    const FOLDER = 'FrontCommun/macros';

    protected $twig = null;
    protected $macros = [];

    public function __construct(\Twig\Environment $twig) {
        $this->setTwig($twig)
            ->load();
    }

    public function get($macro) {
        return $this->macros[$macro] ?? null;
    }

    protected function load() {
        foreach($this->getTwig()->getLoader()->getPaths() as $path) {
            if (!is_dir($path.'/'.self::FOLDER))  continue;
            $this->loadMacros($path.'/'.self::FOLDER);
        }
    }

    protected function loadMacros($path) {
        $files = scandir($path);
        foreach($files as $file) if ($this->isTemplate($file)) $this->loadMacro($file);
    }

    protected function loadMacro($file) {
        $name = pathinfo($file, PATHINFO_FILENAME);
        if (!isset($this->macros[$name])) $this->macros[$name] = new MacroWrapper($this->getTwig()->load(self::FOLDER.'/'.$file));
    }

    protected function isTemplate($file) {
        return in_array(pathinfo($file, PATHINFO_EXTENSION), [ 'html', 'twig', ]);
    }

    protected function setTwig(\Twig\Environment $twig) {
        $this->twig = $twig;
        return $this;
    }

    protected function getTwig() {
        return $this->twig;
    }

    public function __call($method_name, $args) {
        return $this->get($method_name);
    }
}