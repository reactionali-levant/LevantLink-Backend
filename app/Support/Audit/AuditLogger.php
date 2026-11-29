<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\User\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin audit sink for provider-billing (and related) writes.
 *
 * Matches the st-helper AuditLogger call shape used by ProviderBilling
 * services (`success` / `denied` / `error`). Persists to the Laravel log
 * until a durable audit_events table replaces this.
 */
class AuditLogger
{
    private const SENSITIVE_KEY = '/(?:token|secret|password|^code$|api_key)/i';

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function success(string $module, string $action, ?User $actor = null, array $metadata = []): void
    {
        $this->write('info', $module, $action, 'success', $actor, $metadata);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function denied(string $module, string $action, ?User $actor = null, array $metadata = []): void
    {
        $this->write('warning', $module, $action, 'denied', $actor, $metadata);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function failure(string $module, string $action, ?User $actor = null, array $metadata = []): void
    {
        $this->error($module, $action, $actor, $metadata);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function error(string $module, string $action, ?User $actor = null, array $metadata = []): void
    {
        $this->write('error', $module, $action, 'error', $actor, $metadata);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function write(
        string $level,
        string $module,
        string $action,
        string $result,
        ?User $actor,
        array $metadata,
    ): void {
        try {
            Log::{$level}("audit.{$module}.{$action}", [
                'result' => $result,
                'actor_id' => $actor?->getKey(),
                'metadata' => $this->sanitize($metadata) ?: null,
            ]);
        } catch (Throwable $e) {
            Log::error('audit.write_failed', [
                'module' => $module,
                'action' => $action,
                'reason' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitize(array $data): array
    {
        $clean = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match(self::SENSITIVE_KEY, $k)) {
                $clean[$k] = '[redacted]';

                continue;
            }
            $clean[$k] = is_array($v) ? $this->sanitize($v) : $v;
        }

        return $clean;
    }
}
