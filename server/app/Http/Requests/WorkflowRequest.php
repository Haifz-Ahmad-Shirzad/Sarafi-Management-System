<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class WorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}