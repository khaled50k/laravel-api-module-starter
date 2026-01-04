<?php

declare(strict_types=1);

namespace Modules\Audit\Requests;

use Modules\Core\Abstracts\BaseRequest;

class ExportAuditRequest extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('export audit-logs');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'format' => ['sometimes', 'string', 'in:csv,json'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'user_id' => ['sometimes', 'string', 'exists:users,id'],
            'event' => ['sometimes', 'string', 'max:255'],
            'subject_type' => ['sometimes', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'format.in' => 'Export format must be csv or json.',
            'end_date.after_or_equal' => 'End date must be after or equal to start date.',
            'user_id.exists' => 'The specified user does not exist.',
        ];
    }
}
