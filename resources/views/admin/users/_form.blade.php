<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Email address</span>
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Password {{ isset($user) ? '(leave blank to keep the current password)' : '' }}</span>
        <input type="password" name="password" @required(! isset($user)) class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Confirm password</span>
        <input type="password" name="password_confirmation" @required(! isset($user)) class="ui-input">
    </label>
</div>
