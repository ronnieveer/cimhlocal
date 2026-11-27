<?php

namespace App\Http\Requests;

class UpdateUserRequest extends UserRequest
{
    protected function isUpdate(): bool
    {
        return true;
    }
}
