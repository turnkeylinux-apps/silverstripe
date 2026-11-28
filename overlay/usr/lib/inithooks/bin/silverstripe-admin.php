#!/usr/bin/php
<?php

declare(strict_types=1);

use SilverStripe\Core\CoreKernel;
use SilverStripe\ORM\DB;
use SilverStripe\Security\Member;

const WEBROOT = '/var/www/silverstripe';

chdir(WEBROOT);
require WEBROOT . '/vendor/silverstripe/framework/src/includes/autoload.php';

try {
    $input = json_decode(stream_get_contents(STDIN), true, 3, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    fwrite(STDERR, "Invalid Silverstripe administrator input\n");
    exit(1);
}

$email = $input['email'] ?? '';
$password = $input['password'] ?? '';
if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid Silverstripe administrator email\n");
    exit(1);
}
if (!is_string($password) || $password === '') {
    fwrite(STDERR, "Silverstripe administrator password is required\n");
    exit(1);
}

DB::setMustUsePrimary();
$kernel = new CoreKernel(BASE_PATH);
$kernel->boot();

try {
    $member = Member::get()->byID(1);
    if (!$member) {
        throw new RuntimeException('Silverstripe administrator record is missing');
    }

    $member->Email = $email;
    $validation = $member->changePassword($password);
    $valid = $validation->isValid();
    $passwordError = '';
    if (!$valid) {
        $messages = $validation->getMessages();
        if (count($messages) === 1
            && ($messages[0]['message'] ?? '') === 'The password strength is too low. Please use a stronger password.') {
            $passwordError = 'The password strength is too low. Please use a stronger password.';
        } elseif (count($messages) === 1 && isset($messages['PREVIOUS_PASSWORD'])) {
            $passwordError = 'This password was used before. Please choose a different password.';
        }
        if ($passwordError === '') {
            throw new RuntimeException('Silverstripe rejected the administrator details');
        }
    }
} finally {
    $kernel->shutdown();
}

if (!$valid) {
    fwrite(STDERR, $passwordError . "\n");
    exit(10);
}
