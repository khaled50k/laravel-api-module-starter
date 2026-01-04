<?php

declare(strict_types=1);

namespace Modules\Audit\Requests;

use Modules\Core\Abstracts\BaseRequest;

class AuditModelRequest extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('view audit-logs');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'model_type' => ['required', 'string', 'max:255'],
            'model_id' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'model_type.required' => 'Model type is required.',
            'model_id.required' => 'Model ID is required.',
        ];
    }
}
