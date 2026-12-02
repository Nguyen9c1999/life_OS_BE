<?php

namespace App\Http\Requests;

use App\Services\ResourceRegistry;
use Illuminate\Foundation\Http\FormRequest;

class ResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return app(ResourceRegistry::class)->rules($this->route('resource'), $this->user(), $this->isMethod('PATCH'));
    }
}
