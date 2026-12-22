<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    // Código de terceros copiado en public/: no se formatea.
    ->exclude(['public/templates', 'public/plugins', 'public/js/lib', 'public/css/lib']);

return (new PhpCsFixer\Config())
    ->setRules(['@PSR12' => true])
    ->setFinder($finder);
