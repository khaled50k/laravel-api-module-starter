<?php

declare(strict_types=1);

namespace Modules\User\Requests;

use Modules\Core\Abstracts\BaseRequest;

class SyncRolesRequest extends BaseRequest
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
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'roles.required' => 'At least one role must be specified.',
            'roles.min' => 'At least one role must be specified.',
            'roles.*.exists' => 'One or more selected roles do not exist.',
        ];
    }
}
