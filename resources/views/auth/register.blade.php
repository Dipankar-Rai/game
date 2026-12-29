<x-layout title="Join">
    <div class="split wide-end">
    <h1>Create your account</h1>
    <form class="card panel" method="post" action="{{ route('register') }}">
        @csrf
        <x-field name="name" label="Name" autocomplete="name" maxlength="60" />
        <x-field name="email" label="Email" type="email" autocomplete="email" />
        <x-field name="date_of_birth" label="Date of birth" type="date" autocomplete="bday" />
        <x-field name="password" label="Password (8 or more characters, with letters and numbers)" type="password" autocomplete="new-password" />
        <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" />
        <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
            I am {{ config('game.minimum_age') }} or older and understand that coins have no cash value.</label>
        @error('terms')<p class="error">{{ $message }}</p>@enderror
        <button class="button">Join free</button>
        <p>Already a member? <a href="{{ route('login') }}">Log in</a></p>
    </form>
    </div>
</x-layout>
