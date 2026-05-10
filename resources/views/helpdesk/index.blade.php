@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}?v={{ time() }}">
<link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

<div class="helpdesk-page">
  <h1 data-translate="helpdesk_title">{{ \App\Support\JmI18n::t('helpdesk_title', fallback: 'Helpdesk') }}</h1>
  <p class="helpdesk-muted" data-translate="helpdesk_intro">{{ \App\Support\JmI18n::t('helpdesk_intro', fallback: 'Cari nombor tiket anda atau cipta tiket baharu.') }}</p>

  @if (session('helpdesk_success'))
    <div class="alert alert-success" role="alert">
      {{ \App\Support\JmI18n::t('helpdesk_success_prefix', fallback: 'Tiket anda telah dihantar. No. tiket:') }}
      <strong>{{ session('helpdesk_success') }}</strong>.
      {{ \App\Support\JmI18n::t('helpdesk_success_email', fallback: 'Emel pengesahan telah dihantar ke alamat emel anda.') }}
    </div>
  @endif

  <div class="helpdesk-card">
    <p class="helpdesk-muted" data-translate="helpdesk_lookup_hint">{{ \App\Support\JmI18n::t('helpdesk_lookup_hint', fallback: 'Masukkan nombor tiket dan emel yang digunakan semasa menghantar tiket.') }}</p>
    <form method="post" action="{{ route('helpdesk.lookup') }}" class="mt-2">
      @csrf
      <div class="mb-2">
        <label for="lookup_ticket_number" class="form-label mb-1" data-translate="helpdesk_search_label">{{ \App\Support\JmI18n::t('helpdesk_search_label', fallback: 'Nombor tiket') }}</label>
        <input type="text" class="form-control @error('ticket_number') is-invalid @enderror" id="lookup_ticket_number" name="ticket_number"
          value="{{ old('ticket_number') }}"
          data-translate-placeholder="helpdesk_search_placeholder"
          placeholder="{{ \App\Support\JmI18n::t('helpdesk_search_placeholder', fallback: 'cth. 100526/001') }}"
          autocomplete="off" required>
        @error('ticket_number')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      <div class="mb-2">
        <label for="lookup_reporter_email" class="form-label mb-1" data-translate="helpdesk_email">{{ \App\Support\JmI18n::t('helpdesk_email', fallback: 'Emel') }}</label>
        <input type="email" class="form-control @error('reporter_email') is-invalid @enderror" id="lookup_reporter_email" name="reporter_email"
          value="{{ old('reporter_email') }}" autocomplete="email" required>
        @error('reporter_email')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      @error('lookup')
        <div class="alert alert-danger py-2 small">{{ $message }}</div>
      @enderror
      <button type="submit" class="btn btn-outline-success w-100" data-translate="helpdesk_lookup_submit">{{ \App\Support\JmI18n::t('helpdesk_lookup_submit', fallback: 'Lihat tiket') }}</button>
    </form>
  </div>

  <button type="button" class="helpdesk-create-toggle" id="helpdeskCreateToggle" aria-expanded="false"
    data-translate="helpdesk_create_btn">{{ \App\Support\JmI18n::t('helpdesk_create_btn', fallback: 'Cipta tiket') }}</button>

  <div id="helpdesk-create-panel" class="helpdesk-card" style="display:none;">
    <form action="{{ route('helpdesk.store') }}" method="post" enctype="multipart/form-data" id="helpdeskForm">
      @csrf
      <div class="mb-3">
        <label for="category" data-translate="helpdesk_category">{{ \App\Support\JmI18n::t('helpdesk_category', fallback: 'Kategori') }}</label>
        <select name="category" id="category" class="form-select" required>
          <option value="">—</option>
          <option value="technical" @selected(old('category') === 'technical') data-translate-label="helpdesk_cat_technical">{{ \App\Support\JmI18n::t('helpdesk_cat_technical', fallback: 'Aduan teknikal') }}</option>
          <option value="suggestion" @selected(old('category') === 'suggestion') data-translate-label="helpdesk_cat_suggestion">{{ \App\Support\JmI18n::t('helpdesk_cat_suggestion', fallback: 'Cadangan penambahbaikan') }}</option>
          <option value="misconduct" @selected(old('category') === 'misconduct') data-translate-label="helpdesk_cat_misconduct">{{ \App\Support\JmI18n::t('helpdesk_cat_misconduct', fallback: 'Aduan salah laku') }}</option>
        </select>
      </div>

      <div class="mb-3" id="misconduct-block" style="display:none;">
        <label for="reported_user_id" data-translate="helpdesk_reported_member">{{ \App\Support\JmI18n::t('helpdesk_reported_member', fallback: 'Ahli yang diadukan') }}</label>
        <select name="reported_user_id" id="reported_user_id" class="form-select" style="width:100%">
          @if(old('reported_user_id'))
            <option value="{{ old('reported_user_id') }}" selected>{{ old('reported_user_label', '…') }}</option>
          @endif
        </select>
      </div>

      <div id="ticket-fields" style="display:none;">
        <div class="mb-3">
          <label for="reporter_full_name" data-translate="helpdesk_full_name">{{ \App\Support\JmI18n::t('helpdesk_full_name', fallback: 'Nama penuh') }}</label>
          <input type="text" class="form-control" name="reporter_full_name" id="reporter_full_name" required value="{{ old('reporter_full_name') }}">
        </div>
        <div class="mb-3">
          <label for="reporter_email" data-translate="helpdesk_email">{{ \App\Support\JmI18n::t('helpdesk_email', fallback: 'Emel') }}</label>
          <input type="email" class="form-control" name="reporter_email" id="reporter_email" required value="{{ old('reporter_email') }}">
        </div>
        <div class="mb-3">
          <label for="reporter_phone" data-translate="helpdesk_phone">{{ \App\Support\JmI18n::t('helpdesk_phone', fallback: 'No. telefon') }}</label>
          <input type="text" class="form-control" name="reporter_phone" id="reporter_phone" required value="{{ old('reporter_phone') }}">
        </div>
        <div class="mb-3">
          <label data-translate="helpdesk_description">{{ \App\Support\JmI18n::t('helpdesk_description', fallback: 'Keterangan') }}</label>
          <div id="description-editor">{!! old('description') !!}</div>
          <textarea name="description" id="description_input" class="d-none">{{ old('description') }}</textarea>
        </div>
        <div class="mb-3">
          <label for="attachments" data-translate="helpdesk_attachment">{{ \App\Support\JmI18n::t('helpdesk_attachment', fallback: 'Lampiran (PDF atau gambar sahaja — boleh pilih lebih daripada satu)') }}</label>
          <input type="file" class="form-control" name="attachments[]" id="attachments" accept=".pdf,image/*" multiple>
          <p class="helpdesk-muted small mb-0 mt-1" data-translate="helpdesk_attachment_limit">{{ \App\Support\JmI18n::t('helpdesk_attachment_limit', fallback: 'Maksimum 10 fail, setiap fail sehingga 10 MB.') }}</p>
        </div>
        <button type="submit" class="btn btn-success w-100 py-2" data-translate="helpdesk_submit">{{ \App\Support\JmI18n::t('helpdesk_submit', fallback: 'Hantar tiket') }}</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
window.jQuery(function ($) {
  const panel = document.getElementById('helpdesk-create-panel');
  const toggle = document.getElementById('helpdeskCreateToggle');
  const descEmptyMsg = @json(\App\Support\JmI18n::t('helpdesk_err_description', fallback: 'Sila isi keterangan aduan.'));
  const reportedEmptyMsg = @json(\App\Support\JmI18n::t('helpdesk_err_reported', fallback: 'Sila pilih ahli yang diadukan.'));

  toggle.addEventListener('click', function () {
    const open = panel.style.display !== 'none';
    panel.style.display = open ? 'none' : 'block';
    toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
  });

  const quill = new Quill('#description-editor', {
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

  const descInput = document.getElementById('description_input');
  const oldDesc = descInput.value;
  if (oldDesc) {
    quill.root.innerHTML = oldDesc;
  }

  const form = document.getElementById('helpdeskForm');
  const $cat = $('#category');
  const $reported = $('#reported_user_id');
  const misconductBlock = document.getElementById('misconduct-block');
  const ticketFields = document.getElementById('ticket-fields');

  function syncPanels() {
    const cat = $cat.val();
    if (!cat) {
      misconductBlock.style.display = 'none';
      ticketFields.style.display = 'none';
      return;
    }
    if (cat === 'misconduct') {
      misconductBlock.style.display = 'block';
      ticketFields.style.display = $reported.val() ? 'block' : 'none';
    } else {
      misconductBlock.style.display = 'none';
      ticketFields.style.display = 'block';
      $reported.val(null).trigger('change');
    }
  }

  $cat.on('change', syncPanels);
  $reported.on('change', syncPanels);

  const searchUrl = @json(route('helpdesk.members.search'));
  $reported.select2({
    placeholder: @json(\App\Support\JmI18n::t('helpdesk_select_member', fallback: 'Cari nama atau emel…')),
    allowClear: true,
    minimumInputLength: 2,
    ajax: {
      url: searchUrl,
      dataType: 'json',
      delay: 280,
      data: function (params) {
        return { q: params.term || '' };
      },
      processResults: function (data) {
        return { results: data.results || [] };
      },
    },
  });

  form.addEventListener('submit', function (e) {
    descInput.value = quill.root.innerHTML;
    if (!quill.getText().trim()) {
      e.preventDefault();
      window.alert(descEmptyMsg);
      return;
    }
    if ($cat.val() === 'misconduct' && !$reported.val()) {
      e.preventDefault();
      window.alert(reportedEmptyMsg);
    }
  });

  @if(old('category'))
    syncPanels();
  @endif
});
</script>
@endpush
@endsection
