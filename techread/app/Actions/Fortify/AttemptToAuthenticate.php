<?php

namespace App\Actions\Fortify;

use App\Actions\Fortify\Concerns\ThrowsInvalidCredentialsException;
use Laravel\Fortify\Actions\AttemptToAuthenticate as FortifyAttemptToAuthenticate;

class AttemptToAuthenticate extends FortifyAttemptToAuthenticate
{
    use ThrowsInvalidCredentialsException;
}
