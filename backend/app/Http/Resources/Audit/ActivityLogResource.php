<?php

namespace App\Http\Resources\Audit;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/** @mixin Activity */
class ActivityLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'log_name' => $this->log_name,
            'event' => $this->event,
            'description' => $this->description,
            'action' => $this->actionLabel(),
            'causer' => $this->causerPayload(),
            'subject_type' => $this->subjectTypeLabel(),
            'subject_id' => $this->subject_id !== null ? (string) $this->subject_id : null,
            'subject_label' => $this->subjectLabel(),
            'changes' => $this->changesPayload(),
            'properties' => $this->safeProperties(),
            'created_at' => $this->created_at,
        ];
    }

    private function actionLabel(): string
    {
        $logName = $this->log_name ?: 'default';
        $event = $this->event ?: 'activity';

        return $logName.'.'.$event;
    }

    /** @return array{id: int, name: string|null, email: string|null}|null */
    private function causerPayload(): ?array
    {
        $causer = $this->causer;

        if ($causer === null) {
            return null;
        }

        return [
            'id' => (int) $causer->getKey(),
            'name' => $causer->name ?? null,
            'email' => $causer->email ?? null,
        ];
    }

    private function subjectTypeLabel(): ?string
    {
        if ($this->subject_type === null || $this->subject_type === '') {
            return null;
        }

        return Str::of(class_basename($this->subject_type))->snake()->toString();
    }

    private function subjectLabel(): ?string
    {
        $subject = $this->subject;

        if ($subject === null) {
            return null;
        }

        if (isset($subject->name) && is_string($subject->name) && $subject->name !== '') {
            return $subject->name;
        }

        if (isset($subject->order_id) && is_string($subject->order_id)) {
            return $subject->order_id;
        }

        return '#'.$subject->getKey();
    }

    /**
     * @return array<string, array{from: mixed, to: mixed}>|null
     */
    private function changesPayload(): ?array
    {
        $changes = $this->attribute_changes;

        if ($changes === null || $changes->isEmpty()) {
            return null;
        }

        $attributes = $changes->get('attributes', []);
        $old = $changes->get('old', []);

        if (! is_array($attributes) && ! is_array($old)) {
            return null;
        }

        $attributes = is_array($attributes) ? $attributes : [];
        $old = is_array($old) ? $old : [];
        $keys = array_unique([...array_keys($attributes), ...array_keys($old)]);
        $payload = [];

        foreach ($keys as $key) {
            if (! is_string($key) || $this->isSensitiveKey($key)) {
                continue;
            }

            $payload[$key] = [
                'from' => $old[$key] ?? null,
                'to' => $attributes[$key] ?? null,
            ];
        }

        return $payload === [] ? null : $payload;
    }

    /** @return array<string, mixed>|null */
    private function safeProperties(): ?array
    {
        $properties = $this->properties;

        if ($properties === null || $properties->isEmpty()) {
            return null;
        }

        $safe = [];

        foreach ($properties->toArray() as $key => $value) {
            if (! is_string($key) || $this->isSensitiveKey($key)) {
                continue;
            }

            $safe[$key] = $value;
        }

        return $safe === [] ? null : $safe;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        return in_array($normalized, [
            'password',
            'password_confirmation',
            'remember_token',
            'token',
            'pin',
            'secret',
        ], true);
    }
}
