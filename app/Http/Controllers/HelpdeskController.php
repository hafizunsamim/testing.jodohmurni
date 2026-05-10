<?php

namespace App\Http\Controllers;

use App\Mail\HelpdeskTicketSubmittedMail;
use App\Models\HelpdeskTicket;
use App\Models\HelpdeskTicketAttachment;
use App\Models\HelpdeskTicketReply;
use App\Models\HelpdeskTicketReplyAttachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class HelpdeskController extends Controller
{
    private const TZ = 'Asia/Kuala_Lumpur';

    private const SESSION_TICKET_ACCESS = 'helpdesk_ticket_access_id';

    public function index()
    {
        return view('helpdesk.index');
    }

    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'ticket_number' => ['required', 'string', 'max:32'],
            'reporter_email' => ['required', 'email', 'max:255'],
        ]);

        $normalized = $this->normalizeTicketNumber($validated['ticket_number']);
        if (! preg_match('/^\d{6}\/\d{3}$/', $normalized)) {
            return back()
                ->withInput()
                ->withErrors([
                    'ticket_number' => \App\Support\JmI18n::t('helpdesk_err_ticket_format', fallback: 'Format nombor tiket tidak sah. Contoh: 100526/001'),
                ]);
        }

        $email = mb_strtolower(trim($validated['reporter_email']));

        $ticket = HelpdeskTicket::query()
            ->where('ticket_number', $normalized)
            ->first();

        if (! $ticket || mb_strtolower((string) $ticket->reporter_email) !== $email) {
            return back()
                ->withInput()
                ->withErrors([
                    'lookup' => \App\Support\JmI18n::t('helpdesk_lookup_not_found', fallback: 'Tiada tiket dijumpai untuk nombor dan emel tersebut.'),
                ]);
        }

        $request->session()->put(self::SESSION_TICKET_ACCESS, $ticket->id);

        return redirect()->route('helpdesk.ticket.show', $ticket);
    }

    public function show(Request $request, HelpdeskTicket $ticket)
    {
        $this->assertTicketAccess($request, $ticket);

        $ticket->load(['attachments', 'replies.attachments', 'reportedUser']);

        $timeline = $this->buildTimeline($ticket);

        return view('helpdesk.show', [
            'ticket' => $ticket,
            'timeline' => $timeline,
        ]);
    }

    public function storeReply(Request $request, HelpdeskTicket $ticket)
    {
        $this->assertTicketAccess($request, $ticket);

        if (! in_array($ticket->status, [HelpdeskTicket::STATUS_OPEN, HelpdeskTicket::STATUS_PENDING_REVIEW], true)) {
            return redirect()
                ->route('helpdesk.ticket.show', $ticket)
                ->withErrors([
                    'reply' => \App\Support\JmI18n::t('helpdesk_reply_disabled', fallback: 'Tiket ini telah ditutup, diselesaikan atau ditolak. Anda tidak boleh membalas lagi.'),
                ]);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:65535'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,jpeg,jpg,png,gif,webp', 'max:10240'],
        ]);

        $uploadedFiles = $request->file('attachments', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [];
        }

        DB::transaction(function () use ($ticket, $validated, $uploadedFiles) {
            $reply = HelpdeskTicketReply::create([
                'helpdesk_ticket_id' => $ticket->id,
                'event_kind' => HelpdeskTicketReply::KIND_USER_REPLY,
                'actor_display_name' => $ticket->reporter_full_name,
                'body' => $validated['body'],
            ]);

            foreach ($uploadedFiles as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }
                $path = $file->store('helpdesk-attachments', 'public');
                HelpdeskTicketReplyAttachment::create([
                    'helpdesk_ticket_reply_id' => $reply->id,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }

            $ticket->update(['status' => HelpdeskTicket::STATUS_PENDING_REVIEW]);
        });

        return redirect()
            ->route('helpdesk.ticket.show', $ticket)
            ->with('helpdesk_reply_success', true);
    }

    /**
     * @return list<array{kind: string, at: \Illuminate\Support\Carbon, actor: string, body: string, attachment_models: \Illuminate\Database\Eloquent\Collection, escalation_target: ?string, attachment_storage_base: ?string}>
     */
    private function buildTimeline(HelpdeskTicket $ticket): array
    {
        $adminAttachmentBase = $this->adminAttachmentPublicBase();

        $items = [];

        $items[] = [
            'kind' => 'create',
            'at' => $ticket->created_at,
            'actor' => $ticket->reporter_full_name,
            'body' => $ticket->description,
            'attachment_models' => $ticket->attachments,
            'escalation_target' => null,
            'attachment_storage_base' => null,
        ];

        foreach ($ticket->replies->sortBy('created_at') as $reply) {
            $storageBase = null;
            if (in_array($reply->event_kind, [
                HelpdeskTicketReply::KIND_STAFF_REPLY,
                HelpdeskTicketReply::KIND_ESCALATION,
            ], true)) {
                $storageBase = $adminAttachmentBase;
            }

            $items[] = [
                'kind' => $reply->event_kind,
                'at' => $reply->created_at,
                'actor' => $reply->actor_display_name,
                'body' => $reply->body,
                'attachment_models' => $reply->attachments,
                'escalation_target' => $reply->escalation_target_name,
                'attachment_storage_base' => $storageBase,
            ];
        }

        usort($items, function ($a, $b) {
            return $b['at']->timestamp <=> $a['at']->timestamp;
        });

        return $items;
    }

    /**
     * Asas URL untuk /storage/... pada server admin (balasan staff). Null = guna asset() app semasa.
     */
    private function adminAttachmentPublicBase(): ?string
    {
        $base = (string) config('services.admin_app.attachment_base_url', '');
        $base = rtrim($base, '/');

        return $base !== '' ? $base : null;
    }

    private function normalizeTicketNumber(string $raw): string
    {
        $s = strtoupper(trim($raw));
        $s = str_replace(['-', ' ', '\\'], '/', $s);
        while (str_contains($s, '//')) {
            $s = str_replace('//', '/', $s);
        }

        return $s;
    }

    private function assertTicketAccess(Request $request, HelpdeskTicket $ticket): void
    {
        $allowedId = $request->session()->get(self::SESSION_TICKET_ACCESS);
        if ((int) $allowedId !== (int) $ticket->id) {
            abort(403, \App\Support\JmI18n::t('helpdesk_access_denied', fallback: 'Akses ditolak.'));
        }
    }

    /**
     * Select2 AJAX: search members by name, nickname, or email.
     */
    public function searchMembers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';

        $users = User::query()
            ->select(['id', 'name', 'nickname', 'email'])
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('nickname', 'like', $term);
            })
            ->orderBy('name')
            ->limit(30)
            ->get();

        $results = $users->map(function (User $user) {
            $nick = $user->nickname ? ' (' . $user->nickname . ')' : '';
            $text = $user->name . $nick . ' — ' . $user->email;

            return ['id' => $user->id, 'text' => $text];
        });

        return response()->json(['results' => $results]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in([
                HelpdeskTicket::CATEGORY_TECHNICAL,
                HelpdeskTicket::CATEGORY_SUGGESTION,
                HelpdeskTicket::CATEGORY_MISCONDUCT,
            ])],
            'reported_user_id' => [
                'nullable',
                'required_if:category,' . HelpdeskTicket::CATEGORY_MISCONDUCT,
                'exists:users,id',
            ],
            'reporter_full_name' => ['required', 'string', 'max:255'],
            'reporter_email' => ['required', 'email', 'max:255'],
            'reporter_phone' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:65535'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,jpeg,jpg,png,gif,webp', 'max:10240'],
        ]);

        if ($validated['category'] !== HelpdeskTicket::CATEGORY_MISCONDUCT) {
            $validated['reported_user_id'] = null;
        }

        $uploadedFiles = $request->file('attachments', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [];
        }

        $ticket = DB::transaction(function () use ($validated, $uploadedFiles) {
            $dateKey = now(self::TZ)->format('dmy');
            $row = DB::table('helpdesk_daily_counters')->where('date_key', $dateKey)->lockForUpdate()->first();
            if (!$row) {
                DB::table('helpdesk_daily_counters')->insert([
                    'date_key' => $dateKey,
                    'last_number' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $seq = 1;
            } else {
                $seq = (int) $row->last_number + 1;
                DB::table('helpdesk_daily_counters')->where('date_key', $dateKey)->update([
                    'last_number' => $seq,
                    'updated_at' => now(),
                ]);
            }

            $ticketNumber = sprintf('%s/%03d', $dateKey, $seq);

            $ticket = HelpdeskTicket::create([
                'ticket_number' => $ticketNumber,
                'category' => $validated['category'],
                'reporter_full_name' => $validated['reporter_full_name'],
                'reporter_email' => $validated['reporter_email'],
                'reporter_phone' => $validated['reporter_phone'],
                'description' => $validated['description'],
                'reported_user_id' => $validated['reported_user_id'] ?? null,
            ]);

            foreach ($uploadedFiles as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }
                $path = $file->store('helpdesk-attachments', 'public');
                HelpdeskTicketAttachment::create([
                    'helpdesk_ticket_id' => $ticket->id,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }

            return $ticket;
        });

        try {
            Mail::send(new HelpdeskTicketSubmittedMail($ticket));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('helpdesk.index')
            ->with('helpdesk_success', $ticket->ticket_number);
    }
}
