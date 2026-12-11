<?php

return [
    'moved' => 'The record ":title" was moved to the trash.',
    'restored' => 'The record ":title" was restored.',
    'deleted' => 'The record ":title" was deleted for good.',
    'count' => ':type — :count',
    'denied' => [
        'has_active_children' => 'The record cannot be moved to the trash while it has active child records: :children.',
        'parent_trashed' => 'The record cannot be restored while its parent ":parent" is in the trash. Restore the parent first.',
        'unique_conflict' => 'The record cannot be restored: active record #:id has the same value (:fields).',
        'unique_conflict_unknown' => 'The record cannot be restored: an active record has the same value (:fields).',
        'has_references' => 'The record cannot be deleted for good while other records refer to it: :references.',
        'protected_record' => '":title" cannot be moved to the trash: it is a base record.',
        'parent_inactive' => 'The record cannot be restored while the related record ":parent" is inactive. Make it active first.',
    ],
];
