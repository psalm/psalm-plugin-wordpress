<?php // WordPress includes a template from a function, so its variables and "global" are fine

if ($templates_title !== '') {
    echo 'title';
}

global $post;

// a variable that the file itself sets only sometimes is still reported
if ($templates_title !== 'none') {
    $templates_label = 'label';
}
echo $templates_label; // error: PossiblyUndefinedGlobalVariable

function templates_render(): void
{
    if ($templates_footer !== '') { // error: UndefinedVariable
        echo 'footer';
    }
}
