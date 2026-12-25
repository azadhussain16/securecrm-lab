{{-- SECURITY LAB hook: client quick lookup autocomplete (vulnerable mode only). --}}
<div class="position-relative" style="min-width:260px">
    <input type="search" class="form-control" id="clientQuickLookup" placeholder="Quick lookup by company…" autocomplete="off"
           data-lookup-url="{{ route('lab.clients.lookup') }}" data-client-url="{{ url('/clients') }}">
    <div class="list-group position-absolute w-100 shadow-sm d-none" id="clientQuickLookupResults" style="z-index:1050"></div>
</div>

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function () {
            const $input = $('#clientQuickLookup');
            const $results = $('#clientQuickLookupResults');
            let timer;
            $input.on('input', function () {
                clearTimeout(timer);
                const q = $input.val();
                if (q.length < 2) { $results.addClass('d-none').empty(); return; }
                timer = setTimeout(function () {
                    $.getJSON($input.data('lookup-url'), { q: q }).done(function (res) {
                        $results.empty();
                        (res.data || []).forEach(function (c) {
                            const $a = $('<a class="list-group-item list-group-item-action small"></a>')
                                .attr('href', $input.data('client-url') + '/' + c.id);
                            $a.append($('<strong></strong>').text(c.company_name)).append(' ')
                              .append($('<span class="text-secondary"></span>').text(c.client_code + (c.city ? ' · ' + c.city : '')));
                            $results.append($a);
                        });
                        if (!(res.data || []).length) {
                            $results.append($('<div class="list-group-item small text-secondary"></div>').text('No matching clients'));
                        }
                        $results.removeClass('d-none');
                    }).fail((xhr) => Toast.error(errorMessage(xhr)));
                }, 250);
            });
            $(document).on('click', function (e) {
                if (!$(e.target).closest('#clientQuickLookup, #clientQuickLookupResults').length) $results.addClass('d-none');
            });
        });
    </script>
@endpush
