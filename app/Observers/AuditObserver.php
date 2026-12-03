<?php

namespace App\Observers;

use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    private const IGNORED_ATTRIBUTES = [
        'created_at',
        'updated_at',
        'deleted_at',
        'normalized_title',
        'normalized_text',
        'visits_count',
        'completions_count',
        'last_used_at',
    ];

    private const SECRET_ATTRIBUTES = [
        'password_hash',
        'token_hash',
        'password',
    ];

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function created(Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $newValues = $this->sanitizeAttributes($model->getAttributes());
        unset($newValues['id']);

        $this->auditService->log('created', $model, null, $newValues);
    }

    public function updated(Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $changes = $model->getChanges();
        $oldValues = [];
        $newValues = [];

        foreach ($changes as $key => $newValue) {
            if (in_array($key, self::IGNORED_ATTRIBUTES, true)) {
                continue;
            }

            $oldValue = $model->getOriginal($key);

            if (in_array($key, self::SECRET_ATTRIBUTES, true)) {
                $oldValues[$key] = $oldValue !== null ? '[hidden]' : null;
                $newValues[$key] = $newValue !== null ? '[hidden]' : null;
                continue;
            }

            if ($oldValue === $newValue) {
                continue;
            }

            $oldValues[$key] = $oldValue;
            $newValues[$key] = $newValue;
        }

        if ($newValues === []) {
            return;
        }

        $this->auditService->log('updated', $model, $oldValues, $newValues);
    }

    public function deleted(Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $oldValues = $this->sanitizeAttributes($model->getOriginal());

        $this->auditService->log('deleted', $model, $oldValues, null);
    }

    private function sanitizeAttributes(array $attributes): array
    {
        $result = [];

        foreach ($attributes as $key => $value) {
            if (in_array($key, self::IGNORED_ATTRIBUTES, true)) {
                continue;
            }

            if (in_array($key, self::SECRET_ATTRIBUTES, true)) {
                $result[$key] = $value !== null ? '[hidden]' : null;
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
