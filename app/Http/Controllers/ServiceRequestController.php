<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ServiceRequestController extends Controller
{
  
    public function index(Request $request)
    {
        $q        = $request->input('q');
        $urgency  = $request->input('urgency');
        $status   = $request->input('status');
        $sort     = $request->input('sort', 'recent');
        $archived = $request->boolean('archived', false);  
    
        $requests = ServiceRequest::query()
            ->when(!$archived, fn($qr) => $qr->notArchived())  
            ->when($archived,  fn($qr) => $qr->archived())     
            ->when($q, fn($qr) => $qr->where(function($w) use ($q) {
                $w->where('public_id','like',"%{$q}%")
                  ->orWhere('customer_name','like',"%{$q}%")
                  ->orWhere('problem_type','like',"%{$q}%");
            }))
            ->when($urgency, fn($qr) => $qr->where('urgency', $urgency))
            ->when($status,  fn($qr) => $qr->where('status',  $status))
            ->when(
                $sort === 'recent',
                fn($qr) => $qr->latest(),
                fn($qr) => $sort === 'oldest' ? $qr->oldest() : $qr->orderBy('public_id')
            )
            ->paginate(12)
            ->withQueryString(); 
    
        return view('admin.service_request', compact('requests', 'q', 'urgency', 'status', 'sort'));
    }
    
    public function create()
    {
        $workers = $this->getActiveWorkers();
        return view('admin.create_service', compact('workers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'public_id'          => ['required','string','regex:/^\d{4,6}$/','unique:service_requests,public_id'],
            'customer_name'      => ['required','string','max:160'],
            'problem_type'       => ['required','string','max:120'],
            'urgency'            => ['required', Rule::in(['low','medium','high'])],
            'status'             => ['required', Rule::in(['open','assigned','in_progress','resolved','cancelled'])],
            'description'        => ['nullable','string'],
            'service_worker_id'  => ['nullable','string','regex:/^(?:[A-Fa-f0-9\-]{32,36})$/'],
            'address'            => ['nullable','string','max:255'],
            'assigned_date'      => ['nullable','date'],
            'started_time'       => ['nullable','date_format:H:i'],
            'finished_time'      => ['nullable','date_format:H:i','after_or_equal:started_time'],
            'proofs.*'           => ['nullable','image','max:5120'],
            'feedback'           => ['nullable','string','max:255'],
            'remarks'            => ['nullable','string'],
        ]);

        // If service_worker_id comes as UUID string, convert to bin(16); otherwise keep null
        $data['service_worker_id'] = $this->uuidToBin($request->input('service_worker_id'));
        if (!array_key_exists('proofs', $data)) $data['proofs'] = [];

        $serviceRequest = ServiceRequest::create($data);

        $newProofs = [];
        if ($request->hasFile('proofs')) {
            foreach ($request->file('proofs') as $file) {
                if (!$file || !$file->isValid()) continue;
                $path = $file->store("service_requests/{$serviceRequest->public_id}/proofs", 'public');
                $newProofs[] = ['file_path' => $path, 'caption' => null];
            }
        }
        if ($newProofs) {
            $serviceRequest->proofs = array_values(array_merge($serviceRequest->proofs ?? [], $newProofs));
            $serviceRequest->save();
        }

        // We are NOT auto-assigning on create (by requirement)
        return redirect()->route('service_requests.index')->with('success','Service request created.');
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $serviceRequest->load(['worker' => function($q) {
            $q->select('id','public_id','first_name','last_name','full_name');
        }]);

        return view('admin.view_request', ['requestItem' => $serviceRequest]);
    }

    public function edit(ServiceRequest $serviceRequest)
    {
        $workers = $this->getActiveWorkers();
        return view('admin.edit_service', ['requestItem' => $serviceRequest, 'workers' => $workers]);
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
{
    $data = $request->validate([
        'customer_name'      => ['required','string','max:160'],
        'problem_type'       => ['required','string','max:120'],
        'urgency'            => ['required', Rule::in(['low','medium','high'])],
        'status'             => ['required', Rule::in(['open','assigned','in_progress','resolved','cancelled'])],
        'description'        => ['nullable','string'],
        'service_worker_id'  => ['nullable','string'], // keep nullable
        'address'            => ['nullable','string','max:255'],
        'assigned_date'      => ['nullable','date'],
        'started_time'       => ['nullable','date_format:H:i'],
        'finished_time'      => ['nullable','date_format:H:i','after_or_equal:started_time'],
        'proofs.*'           => ['nullable','image','max:5120'],
        'remove_proofs'      => ['sometimes','array'],
        'remove_proofs.*'    => ['integer','min:0'],
        'feedback'           => ['nullable','string','max:255'],
        'remarks'            => ['nullable','string'],
    ]);

    $oldStatus = $serviceRequest->status;

    // ✅ Update request first
    $serviceRequest->update($data);

    // ✅ AUTO-ASSIGN if moved to assigned/in_progress AND no worker yet
    if (in_array($serviceRequest->status, ['assigned','in_progress']) && !$serviceRequest->service_worker_id) {
        $worker = $this->pickLeastBusyWorker();
        if ($worker) {
            $serviceRequest->service_worker_id = $worker->id;
            $serviceRequest->assigned_date     = now()->toDateString();
            $serviceRequest->save();
        }
    }

    // 🔔 Notify client if status changed
    if ($oldStatus !== $serviceRequest->status) {
        $this->notifyStatusChange($serviceRequest, $oldStatus, $serviceRequest->status);
    }

    return redirect()->route('service_requests.index')
                     ->with('success','Service request updated.');
}

  // app/Http/Controllers/ServiceRequestController.php

public function destroy(ServiceRequest $serviceRequest)
{
    // ✅ ARCHIVE (do not delete files here)
    $serviceRequest->archive();

    return redirect()->route('service_requests.index')
                     ->with('success','Service request archived.');
}

public function restore(int $id)
{
    $sr = ServiceRequest::where('id', $id)->firstOrFail();
    $sr->restore();

    return redirect()->route('service_requests.index')
                     ->with('success','Service request restored.');
}

public function forceDelete(int $id)
{
    $sr = ServiceRequest::where('id', $id)->firstOrFail();

    // (only for permanent delete) remove proof files
    foreach ($sr->proofs ?? [] as $item) {
        $fp = $item['file_path'] ?? null;
        if ($fp && \Storage::disk('public')->exists($fp)) {
            \Storage::disk('public')->delete($fp);
        }
    }

    $sr->delete(); // hard delete
    return redirect()->route('service_requests.index')
                     ->with('success','Service request permanently deleted.');
}


    /**
     * Optional: admin "approve" action that puts request into 'assigned' and triggers auto-assign.
     */
    public function approve(ServiceRequest $serviceRequest)
    {
        $old = $serviceRequest->status;
        $serviceRequest->status = 'assigned';
        $serviceRequest->save();

        // Try to auto-assign if still empty
        if (empty($serviceRequest->service_worker_id)) {
            if ($worker = $this->pickLeastLoadedWorker()) {
                $serviceRequest->service_worker_id = $this->uuidToBin($worker->public_id ?? null);
                $serviceRequest->assigned_date     = now()->toDateString();
                $serviceRequest->save();
            }
        }

        $this->notifyStatusChange($serviceRequest, $old, $serviceRequest->status, 'Your request has been approved');

        return back()->with('success', 'Request approved and client notified.');
    }

    /* ===================== Helpers ===================== */

    private function getActiveWorkers()
    {
        return User::query()
            ->where('role', 'service_worker')
            ->where('status', 'active')
            ->orderByRaw('COALESCE(full_name, CONCAT(COALESCE(first_name,""), " ", COALESCE(last_name,"")), public_id) ASC')
            ->get(['id','public_id','first_name','last_name','full_name']);
    }

    /**
     * Pick an active service worker with the lowest active workload.
     * Workload counts requests in statuses: open, assigned, in_progress.
     * Returns a User or null.
     */
    private function pickLeastBusyWorker(): ?\App\Models\User
    {
        return \App\Models\User::query()
            ->where('users.role', 'service_worker')
            ->where('users.status', 'active')
            ->select('users.*')
            ->selectSub(function ($q) {
                $q->from('service_requests as sr')
                  ->selectRaw('COUNT(*)')
                  ->whereColumn('sr.service_worker_id', 'users.id')
                  ->whereIn('sr.status', ['open','assigned','in_progress']);
            }, 'workload')
            ->orderBy('workload', 'asc')
            ->orderBy('users.id', 'asc')
            ->first();
    }
    /**
     * Convert UUID string (with/without dashes) to BINARY(16).
     */
    private function uuidToBin(?string $uuid): ?string
    {
        if (!$uuid) return null;
        $hex = strtolower(str_replace('-', '', ltrim($uuid, '0x')));
        return (ctype_xdigit($hex) && strlen($hex) === 32) ? hex2bin($hex) : null;
    }

    /**
     * Create a notification + recipient for the request owner when status changes.
     */
    private function notifyStatusChange(ServiceRequest $sr, ?string $old, string $new, ?string $customTitle = null): void
    {
        if (!$sr->user_id) return;

        $label = fn($v) => ucfirst(str_replace('_', ' ', (string) $v));

        $title = $customTitle ?: ("Request #{$sr->id} status updated: " . $label($new));
        $desc  = $old === null
            ? "Your service request #{$sr->id} is now {$label($new)}."
            : "Your service request #{$sr->id} changed from {$label($old)} to {$label($new)}.";

        $notification = Notification::create([
            'id'          => (string) Str::uuid(),
            'title'       => $title,
            'date'        => now()->toDateString(),
            'description' => $desc,
            'image_path'  => null,
        ]);

        NotificationRecipient::create([
            'notification_id'    => $notification->id,
            'user_id'            => $sr->user_id,
            'service_request_id' => $sr->id,
            'read_at'            => null,
        ]);
    }
}
