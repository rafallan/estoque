<?php

namespace App\Http\Middleware;

use App\Actions\Auditing\RecordHttpAudit;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordAuditLog
{
    public function __construct(private RecordHttpAudit $recordHttpAudit) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $user = $request->user();
        $response = $next($request);
        $user ??= $request->user();

        if ($user instanceof User && $request->route() !== null) {
            try {
                $this->recordHttpAudit->execute($request, $response, $user, $startedAt);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $response;
    }
}
