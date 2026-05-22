@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Dashboard Overview</h4>
        <button type="button" class="btn btn-primary d-flex align-items-center" onclick="openMonitorPanel()">
            <iconify-icon icon="material-symbols:monitor-outline" width="16" height="16" class="me-1"></iconify-icon>
            Open Monitor Panel
        </button>
    </div>

    <livewire:widgets.stats />
    <livewire:widgets.users-count />
    <livewire:widgets.sales-analytic />
@endsection
@section('scripts')
    <script src="{{ asset('assets/plugins/apexcharts-bundle/js/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js') }}"></script>

    <script>
        async function openMonitorPanel() {
            const button = event.target;
            const originalText = button.innerHTML;

            try {
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connecting...';
                button.disabled = true;

                const res = await fetch('/monitor/url');
                const data = await res.json();

                if (!data.monitor_url || !data.payload) {
                    Swal.fire({
                        title: 'Error',
                        text: data.error || 'Invalid monitor response',
                        icon: 'error'
                    });
                    return;
                }

                // Create POST Form
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = data.monitor_url;
                form.target = '_blank';

                // Add JWT payload
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'payload';
                input.value = data.payload;
                form.appendChild(input);

                document.body.appendChild(form);
                form.submit(); // Opens NEW TAB with POST request
                form.remove();

            } catch (error) {
                console.log('Error Opening Monitor Panel:', error);

                Swal.fire({
                    title: 'Error',
                    text: 'Unable to connect to monitor panel',
                    icon: 'error'
                });
            } finally {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }
    </script>
@endsection
