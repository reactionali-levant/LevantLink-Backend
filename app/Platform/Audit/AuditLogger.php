<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Support\Audit\AuditLogger as SupportAuditLogger;

/**
 * Back-compat alias — Prefer App\Support\Audit\AuditLogger.
 */
final class AuditLogger extends SupportAuditLogger
{
}
