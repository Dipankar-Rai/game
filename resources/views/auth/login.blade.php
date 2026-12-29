<x-layout title="Log in">
    <div class="split wide-end">
    <h1>Log in</h1>
    <form class="card panel" method="post" action="{{ route('login') }}">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" />
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
        <button class="button">Log in</button>
        <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    </form>
    </div>
</x-layout>
