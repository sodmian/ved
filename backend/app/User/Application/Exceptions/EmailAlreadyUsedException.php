<?php

namespace App\User\Application\Exceptions;

final class EmailAlreadyUsedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Email is already in use');
    }
}
