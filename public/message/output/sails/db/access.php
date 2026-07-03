<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = array(
    'message/sails:use' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'user' => CAP_ALLOW,
        ),
    ),
    'message/sails:manage' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,   // ← FIXED: was 'admin'
        ),
    ),
);