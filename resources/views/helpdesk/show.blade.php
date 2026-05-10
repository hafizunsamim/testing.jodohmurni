@extends('layouts.app')

@php
  use App\Models\HelpdeskTicket;
  use App\Models\HelpdeskTicketReply;
  $tz = 'Asia/Kuala_Lumpur';
  $categoryLabel = match ($ticket->category) {
    HelpdeskTicket::CATEGORY_TECHNICAL => \App\Support\JmI18n::t('helpdesk_cat_technical', fallback: 'Aduan teknikal'),
    HelpdeskTicket::CATEGORY_SUGGESTION => \App\Support\JmI18n::t('helpdesk_cat_suggestion', fallback: 'Cadangan penambahbaikan'),
    HelpdeskTicket::CATEGORY_MISCONDUCT => \App\Support\JmI18n::t('helpdesk_cat_misconduct', fallback: 'Aduan salah laku'),
    default => $ticket->category,
  };
  $statusLabel = match ($ticket->status) {
    HelpdeskTicket::STATUS_OPEN => \App\Support\JmI18n::t('helpdesk_status_open', fallback: 'Terbuka'),
    HelpdeskTicket::STATUS_PENDING_REVIEW => \App\Support\JmI18n::t('helpdesk_status_pending_review', fallback: 'Menunggu semakan'),
    HelpdeskTicket::STATUS_RESOLVED => \App\Support\JmI18n::t('helpdesk_status_resolved', fallback: 'Selesai'),
    HelpdeskTicket::STATUS_CLOSED => \App\Support\JmI18n::t('helpdesk_status_closed', fallback: 'Ditutup'),
    HelpdeskTicket::STATUS_REJECTED => \App\Support\JmI18n::t('helpdesk_status_rejected', fallback: 'Ditolak'),
    default => $ticket->status,
  };
  $canReporterReply = in_array($ticket->status, [
    HelpdeskTicket::STATUS_OPEN,
    HelpdeskTicket::STATUS_PENDING_REVIEW,
  ], true);
@endphp

@section('content')
<link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}?v={{ time() }}">
@if ($canReporterReply)
<link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
@endif

<div class="helpdesk-page helpdesk-page--wide">
  <p class="mb-3">
    <a href="{{ route('helpdesk.index') }}" class="text-decoration-none" data-translate="helpdesk_back">{{ \App\Support\JmI18n::t('helpdesk_back', fallback: 'Kembali ke helpdesk') }}</a>
  </p>

  <h1 class="mb-3" data-translate="helpdesk_ticket_heading">{{ \App\Support\JmI18n::t('helpdesk_ticket_heading', fallback: 'Butiran tiket') }}</h1>

  @if (session('helpdesk_reply_success'))
    <div class="alert alert-success" role="alert" data-translate="helpdesk_reply_success">{{ \App\Support\JmI18n::t('helpdesk_reply_success', fallback: 'Balasan anda telah dihantar.') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">
      <ul class="mb-0 small">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif
  <div class="helpdesk-card helpdesk-summary-card mb-4">
    <div class="row g-2 small">
      <div class="col-sm-4 text-muted" data-translate="helpdesk_ticket_no">{{ \App\Support\JmI18n::t('helpdesk_ticket_no', fallback: 'No. tiket') }}</div>
      <div class="col-sm-8 fw-semibold">{{ $ticket->ticket_number }}</div>
      <div class="col-sm-4 text-muted" data-translate="helpdesk_ticket_category">{{ \App\Support\JmI18n::t('helpdesk_ticket_category', fallback: 'Kategori') }}</div>
      <div class="col-sm-8">{{ $categoryLabel }}</div>
      <div class="col-sm-4 text-muted" data-translate="helpdesk_ticket_status">{{ \App\Support\JmI18n::t('helpdesk_ticket_status', fallback: 'Status') }}</div>
      <div class="col-sm-8"><span class="helpdesk-status-pill">{{ $statusLabel }}</span></div>
    </div>
  </div>

  <h2 class="h5 mb-3 helpdesk-timeline-page-title" data-translate="helpdesk_timeline_heading">{{ \App\Support\JmI18n::t('helpdesk_timeline_heading', fallback: 'Sejarah tiket') }}</h2>

  <div class="helpdesk-timeline">
    @foreach ($timeline as $item)
      @php
        $isCreate = $item['kind'] === 'create';
        $dateClass = $isCreate ? 'helpdesk-timeline-date--create' : 'helpdesk-timeline-date--event';
        $dotClass = match ($item['kind']) {
          'create' => 'helpdesk-timeline-dot--create',
          HelpdeskTicketReply::KIND_USER_REPLY => 'helpdesk-timeline-dot--reply',
          HelpdeskTicketReply::KIND_STAFF_REPLY => 'helpdesk-timeline-dot--staff',
          HelpdeskTicketReply::KIND_ESCALATION => 'helpdesk-timeline-dot--escalate',
          default => 'helpdesk-timeline-dot--reply',
        };
        $statusLine = match ($item['kind']) {
          'create' => \App\Support\JmI18n::t('helpdesk_timeline_create', ['name' => $item['actor']]),
          HelpdeskTicketReply::KIND_USER_REPLY => \App\Support\JmI18n::t('helpdesk_timeline_reply', ['name' => $item['actor']]),
          HelpdeskTicketReply::KIND_STAFF_REPLY => \App\Support\JmI18n::t('helpdesk_timeline_staff', ['name' => $item['actor']]),
          HelpdeskTicketReply::KIND_ESCALATION => \App\Support\JmI18n::t('helpdesk_timeline_escalate', [
            'name' => $item['actor'],
            'target' => $item['escalation_target'] ?? '—',
          ]),
          default => $item['kind'],
        };
        $headerClass = match ($item['kind']) {
          HelpdeskTicketReply::KIND_ESCALATION => 'helpdesk-timeline-status--accent',
          HelpdeskTicketReply::KIND_USER_REPLY => 'helpdesk-timeline-status--reply',
          default => 'helpdesk-timeline-status--default',
        };
      @endphp
      <article class="helpdesk-timeline-item">
        <div class="helpdesk-timeline-rail" aria-hidden="true">
          <span class="helpdesk-timeline-dot {{ $dotClass }}"></span>
        </div>
        <div class="helpdesk-timeline-card">
          <div class="helpdesk-timeline-date {{ $dateClass }}">{{ $item['at']->timezone($tz)->format('d/m/Y H:i') }}</div>
          <h3 class="helpdesk-timeline-status {{ $headerClass }}">{{ $statusLine }}</h3>
          <div class="helpdesk-timeline-body ql-snow">
            <div class="ql-editor" style="padding:0;border:none;">{!! $item['body'] !!}</div>
          </div>
          @if ($item['attachment_models']->isNotEmpty())
            <ul class="helpdesk-attach-list mb-0 mt-2">
              @foreach ($item['attachment_models'] as $att)
                @php
                  $attachBase = $item['attachment_storage_base'] ?? null;
                  $attachUrl = $attachBase
                    ? rtrim($attachBase, '/') . '/storage/' . $att->path
                    : asset('storage/' . $att->path);
                @endphp
                <li>
                  <a href="{{ $attachUrl }}" target="_blank" rel="noopener noreferrer">{{ $att->original_name ?: basename($att->path) }}</a>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </article>
    @endforeach
  </div>

  @if ($canReporterReply)
    <div class="helpdesk-card mt-4">
      <h2 class="h6 mb-3" data-translate="helpdesk_reply_heading">{{ \App\Support\JmI18n::t('helpdesk_reply_heading', fallback: 'Balas tiket ini') }}</h2>
      <form action="{{ route('helpdesk.ticket.reply', $ticket) }}" method="post" enctype="multipart/form-data" id="helpdeskReplyForm">
        @csrf
        <div class="mb-3">
          <label class="form-label" data-translate="helpdesk_description">{{ \App\Support\JmI18n::t('helpdesk_description', fallback: 'Keterangan') }}</label>
          <div id="reply-description-editor">{!! old('body') !!}</div>
          <textarea name="body" id="reply_body_input" class="d-none">{{ old('body') }}</textarea>
        </div>
        <div class="mb-3">
          <label for="reply_attachments" class="form-label" data-translate="helpdesk_attachment">{{ \App\Support\JmI18n::t('helpdesk_attachment', fallback: 'Lampiran') }}</label>
          <input type="file" class="form-control" name="attachments[]" id="reply_attachments" accept=".pdf,image/*" multiple>
          <p class="helpdesk-muted small mb-0 mt-1" data-translate="helpdesk_attachment_limit">{{ \App\Support\JmI18n::t('helpdesk_attachment_limit', fallback: '') }}</p>
        </div>
        <button type="submit" class="btn btn-success" data-translate="helpdesk_reply_submit">{{ \App\Support\JmI18n::t('helpdesk_reply_submit', fallback: 'Hantar balasan') }}</button>
      </form>
    </div>
  @else
    <div class="helpdesk-card mt-4">
      <p class="helpdesk-muted mb-0" data-translate="helpdesk_reply_disabled">{{ \App\Support\JmI18n::t('helpdesk_reply_disabled', fallback: 'Tiket ini telah ditutup, diselesaikan atau ditolak. Anda tidak boleh membalas lagi.') }}</p>
    </div>
  @endif
</div>

@if ($canReporterReply)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script>
window.jQuery(function ($) {
  const descEmptyMsg = @json(\App\Support\JmI18n::t('helpdesk_err_description', fallback: 'Sila isi keterangan.'));
  const quill = new Quill('#reply-description-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ header: [1, 2, false] }],
        ['bold', 'italic', 'underline'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['link'],
        ['clean'],
      ],
    },
  });
  const bodyInput = document.getElementById('reply_body_input');
  if (bodyInput.value) {
    quill.root.innerHTML = bodyInput.value;
  }
  document.getElementById('helpdeskReplyForm').addEventListener('submit', function (e) {
    bodyInput.value = quill.root.innerHTML;
    if (!quill.getText().trim()) {
      e.preventDefault();
      window.alert(descEmptyMsg);
    }
  });
});
</script>
@endpush
@endif
@endsection
