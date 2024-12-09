<?php
header("Content-type: text/css");

    for ($i = 1; $i <= 100; $i++) {
        echo ".width-{$i} { width: {$i}%; }\n";
        echo ".height-{$i} { height: {$i}%; }\n";
        echo ".font-size-{$i}pt { font-size: {$i}pt; }\n";
        echo ".font-size-{$i}rem { font-size: {$i}rem; }\n";
        echo ".font-size-{$i}em { font-size: {$i}em; }\n";
        echo ".font-size-{$i}px { font-size: {$i}px; }\n";
    }
?>
