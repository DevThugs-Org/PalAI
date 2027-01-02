<dialog id="confirm" aria-labelledby="question" aria-describedby="result">
    <h2 id="question"></h2>
    <p id="result"></p>
    <form method="dialog" class="actions">
        <x-admin.button autofocus>{{ __('admin.back') }}</x-admin.button>
        <x-admin.button type="button" variant="primary" data-accept></x-admin.button>
    </form>
</dialog>
<p id="live" class="sr-only" role="status" data-message="{{ __('admin.sending') }}"></p>
