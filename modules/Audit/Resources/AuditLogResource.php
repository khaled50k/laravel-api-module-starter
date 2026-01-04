<?php

declare(strict_types=1);

namespace Modules\Audit\Resources;

use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseResource;

class AuditLogResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'log_name' => $this->log_name,
            'description' => $this->description,
            'event' => $this->event,
            'subject' => $this->when($this->subject, function () {
                return [
                    'type' => class_basename($this->subject_type),
                    'id' => $this->subject_id,
                    'name' => method_exists($this->subject, 'getDisplayNameAttribute')
                        ? $this->subject->display_name
                        : ($this->subject->name ?? $this->subject->title ?? null),
                ];
            }),
            'causer' => $this->when($this->causer, function () {
                return [
                    'type' => class_basename($this->causer_type),
                    'id' => $this->causer_id,
                    'name' => $this->causer->name ?? null,
                ];
            }),
            'properties' => $this->properties,
            'changes' => $this->when(
                $this->properties->has('old') || $this->properties->has('attributes'),
                function () {
                    return [
                        'old' => $this->properties->get('old', []),
                        'new' => $this->properties->get('attributes', []),
                    ];
                }
            ),
            'ip_address' => $this->properties->get('ip'),
            'user_agent' => $this->properties->get('user_agent'),
            'created_at' => $this->created_at->toIso8601String(),
            'human_time' => $this->created_at->diffForHumans(),
        ];
    }
}
