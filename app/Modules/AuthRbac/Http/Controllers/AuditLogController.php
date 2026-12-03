<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\AuthRbac\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        abort_unless($request->user()->can('core.audit.view'), 403);

        $clinicId = (int) $context->clinicId();
        $event = trim((string) $request->string('event'));

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->where('clinic_id', $clinicId)
            ->when($event !== '', fn ($q) => $q->where('event', 'like', "%{$event}%"))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('modules.auth.audit.index', compact('logs', 'event'));
    }
}
