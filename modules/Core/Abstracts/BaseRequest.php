<?php

declare(strict_types=1);

namespace Modules\Core\Abstracts;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\Response;

abstract class BaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Handle a failed validation attempt.
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->toArray(),
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'error_code' => 'VALIDATION_ERROR',
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY)
        );
    }

    /**
     * Handle a failed authorization attempt.
     *
     * @throws HttpResponseException
     */
    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'You are not authorized to perform this action',
                'errors' => [],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'error_code' => 'FORBIDDEN',
                ],
            ], Response::HTTP_FORBIDDEN)
        );
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [];
    }

    /**
     * Get custom attributes for validation errors.
     */
    public function attributes(): array
    {
        return [];
    }
}
