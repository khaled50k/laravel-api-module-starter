<?php

declare(strict_types=1);

namespace Modules\User\Requests;

use Modules\Core\Abstracts\BaseRequest;

class RevokePermissionRequest extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('assign roles');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'permission' => ['required', 'string', 'exists:permissions,name'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'permission.required' => 'Permission name is required.',
            'permission.exists' => 'The specified permission does not exist.',
        ];
    }
}
