<?php

declare(strict_types=1);

namespace Modules\User\Requests;

use Modules\Core\Abstracts\BaseRequest;

class SyncPermissionsRequest extends BaseRequest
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
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'permissions.required' => 'Permissions array is required.',
            'permissions.*.exists' => 'One or more selected permissions do not exist.',
        ];
    }
}
