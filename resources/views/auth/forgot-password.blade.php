<x-layout title="Forgot password">
    <div class="split wide-end">
    <h1>Reset your password</h1>
    <form class="card panel" method="post" action="{{ route('password.email') }}">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" />
        <button class="button">Send reset link</button>
    </form>
    </div>
</x-layout>
