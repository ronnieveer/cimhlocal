<?php

namespace App\Http\Requests;

class StoreUserRequest extends UserRequest
{
    protected function isUpdate(): bool
    {
        return false;
    }
}
