@if ($errors->any())
    <x-status-message type="error" data-form-errors>{{ __('admin.common.errors_summary') }}</x-status-message>
@endif
