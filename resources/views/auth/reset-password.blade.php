<x-layout title="New password">
    <div class="split wide-end">
    <h1>Choose a new password</h1>
    <form class="card panel" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" autocomplete="username" />
        <x-field name="password" label="New password (8 or more characters, with letters and numbers)" type="password" autocomplete="new-password" />
        <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" />
        <button class="button">Change password</button>
    </form>
    </div>
</x-layout>
