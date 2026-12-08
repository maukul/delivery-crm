<?php

/*
 * Interface texts shared with the frontend, which imports the same file.
 */
return json_decode(
    (string) file_get_contents(lang_path('ui/'.basename(__DIR__).'.json')),
    true,
    flags: JSON_THROW_ON_ERROR,
);
